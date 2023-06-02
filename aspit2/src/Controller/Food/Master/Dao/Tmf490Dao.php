<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Master\Item\Tmf490ColumnDefine;
use App\Controller\Food\Master\Tmf490Controller;


/**
 * 「業者食材一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 神宮
 * @version  Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version  Rev 19.6.6   （help-4134）の関連：一般ユーザで管理者ユーザのアップロード関連ファイルをＤＬ可能だった問題に対応 by 吉村
 * @version  Rev 20.3.26  No.124 仕入先食材マスタ検索実行時内部エラー対応(help-5421) by 川村
 * @version  Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */
class Tmf490Dao extends BaseAspitFoodDao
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


    //region 初期表示時用のチェック処理関連

    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 表示制御用の設定リスト取得処理
     *
     * 特殊フォーマットによる項目表示のチェックをまとめて行う
     *
     * @param string $mode      'view' or 'download'
     * @param string $kigyoCode 選択企業CD
     * @return array            特殊フォーマットの有無
     *                          [
     *                          '項目設定'      => 0 or 1 ※個別設定の有無
     *                          '店舗毎単価項目設定' => 0 or 1 ※店舗毎単価ダウンロード項目の個別設定の有無
     *                          '発注ｺﾝﾄﾛｰﾙ有無' => 0 or 1 ※明細部一覧の項目表示制御用
     *                          'FDB加入区分'   => 0 or 1 ※明細部一覧の項目表示制御用
     *                          'N価使用'       => 0 or 1 ※明細部一覧の項目表示制御用
     *                          '企業情報上書更新ボタン表示有無' => 0 or 1 ※検索画面の表示制御用
     *                          '不要食材削除フラグ'           => 0 or 1 ※検索画面の表示制御用
     *                          '中分類有無'                  => 0 or 1 ※検索画面の表示制御用
     *                          '店舗毎単価ダウンロードボタン表示有無' => 0 or 1 ※検索画面の表示制御用
     *                          ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDisplaySetting(string $mode, string $kigyoCode = ''): array
    {
        if ($kigyoCode) {
            //SQL構築（企業指定あり時）
            $sql = <<<SQL
SELECT
 CASE WHEN EXISTS
 (SELECT * FROM [M_業者食材一覧表示項目設定] WITH(NOLOCK)
   WHERE [業者CD] = [M_仕入先].[仕入先CD]
     AND [項目ID] > 0
     AND [表示対象区分] = :displayTargetKubun
 )
 THEN 1
 ELSE 0
 END AS 項目設定
,CASE WHEN EXISTS
 (SELECT * FROM [M_業者食材一覧表示項目設定] WITH(NOLOCK)
   WHERE [業者CD] = [M_仕入先].[仕入先CD]
     AND [項目ID] > 0
     AND [表示対象区分] = '3'
 )
 THEN 1
 ELSE 0
 END AS 店舗毎単価DL項目設定
,CASE WHEN EXISTS
 (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_企業選択].[企業CD]
 )
 THEN 1
 ELSE 0
 END AS 発注ｺﾝﾄﾛｰﾙ有無
,ISNULL([FDB使用区分], 0) AS FDB加入区分
,CASE WHEN EXISTS
 (SELECT * FROM [M_取引設定] WITH(NOLOCK)
   WHERE [M_取引設定].[企業CD] = [M_企業選択].[企業CD]
     AND [M_取引設定].[仕入先CD] = [M_企業選択].[仕入先CD]
     AND [N価使用区分] = 1
 )
 THEN 1
 ELSE 0
 END AS N価使用
,ISNULL([MNT_ﾎﾞﾀﾝ制御].[業者食材一覧], 0) AS 企業情報上書更新ボタン表示有無
,CASE WHEN EXISTS
 (SELECT * FROM [M_企業修正] WITH(NOLOCK)
   WHERE [M_企業修正].[企業CD] = [M_企業選択].[企業CD]
   AND [M_企業修正].[不要食材削除フラグ] = 1
 )
 THEN 1
 ELSE 0
 END AS 不要食材削除フラグ
,CASE WHEN EXISTS
 (SELECT * FROM [M_中分類] WITH(NOLOCK)
   WHERE [M_中分類].[企業CD] = [M_企業選択].[企業CD]
 )
 THEN 1
 ELSE 0
 END AS 中分類有無
,CASE WHEN EXISTS
 (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
   WHERE [M_企業仕入先].[企業CD] = [M_企業選択].[企業CD]
     AND [M_企業仕入先].[仕入先CD] = [M_企業選択].[仕入先CD]
     AND [M_企業仕入先].[食材承認ルート使用有無区分] = 1
 )
 THEN 1
 ELSE 0
 END AS 食材承認ルート使用有無区分
,[M_ｺﾝﾄﾛｰﾙ].[新消費税区分使用ﾌﾗｸﾞ]
,[M_ｺﾝﾄﾛｰﾙ].[伝票明細入力対象使用ﾌﾗｸﾞ]
,CASE WHEN EXISTS
 (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
    WHERE [M_企業仕入先].[仕入先CD] = [M_企業選択].[仕入先CD]
    AND [M_企業仕入先].[店舗毎単価使用区分] = 1
 )
 THEN 1
 ELSE 0
 END AS 店舗毎単価ダウンロードボタン表示有無
 FROM [M_企業選択] WITH(NOLOCK)
 INNER JOIN [M_仕入先]
   ON [M_仕入先].[仕入先CD] = [M_企業選択].[仕入先CD]
 CROSS JOIN [M_ｺﾝﾄﾛｰﾙ]
 LEFT JOIN [MNT_ﾎﾞﾀﾝ制御] WITH(NOLOCK)
   ON [MNT_ﾎﾞﾀﾝ制御].[企業区分] = 2
  AND [MNT_ﾎﾞﾀﾝ制御].[企業CD] = [M_企業選択].[仕入先CD]
 WHERE [M_企業選択].[企業CD] = :kigyoCode
   AND [M_企業選択].[仕入先CD] = :shiiresakiCode
   AND [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
SQL;
        } else {
            //SQL構築（企業指定ナシ時）
            $sql = <<<SQL
SELECT
 CASE WHEN EXISTS
 (SELECT * FROM [M_業者食材一覧表示項目設定] WITH(NOLOCK)
   WHERE [業者CD] = [M_仕入先].[仕入先CD]
     AND [項目ID] > 0
     AND [表示対象区分] = :displayTargetKubun
 )
 THEN 1
 ELSE 0
 END AS 項目設定
,CASE WHEN EXISTS
 (SELECT * FROM [M_業者食材一覧表示項目設定] WITH(NOLOCK)
   WHERE [業者CD] = [M_仕入先].[仕入先CD]
     AND [項目ID] > 0
     AND [表示対象区分] = '3'
 )
 THEN 1
 ELSE 0
 END AS 店舗毎単価項目設定
,CASE WHEN EXISTS
 (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   WHERE EXISTS (SELECT * FROM [M_企業選択] WITH(NOLOCK) WHERE [M_企業選択].[企業CD] = [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] AND [M_企業選択].[仕入先CD] = [M_仕入先].[仕入先CD])
 )
 THEN 1
 ELSE 0
 END AS 発注ｺﾝﾄﾛｰﾙ有無
,ISNULL([FDB使用区分], 0) AS FDB加入区分
,CASE WHEN EXISTS
 (SELECT * FROM [M_取引設定] WITH(NOLOCK)
   WHERE [M_取引設定].[仕入先CD] = [M_仕入先].[仕入先CD]
     AND [N価使用区分] = 1
 )
 THEN 1
 ELSE 0
 END AS N価使用
,ISNULL([MNT_ﾎﾞﾀﾝ制御].[業者食材一覧], 0) AS 企業情報上書更新ボタン表示有無
,CASE WHEN EXISTS
 (SELECT * FROM [M_企業修正] WITH(NOLOCK)
   WHERE EXISTS (SELECT * FROM [M_企業選択] WITH(NOLOCK) WHERE [M_企業選択].[企業CD] = [M_企業修正].[企業CD] AND [M_企業選択].[仕入先CD] = [M_仕入先].[仕入先CD])
   AND [M_企業修正].[不要食材削除フラグ] = 1
 )
 THEN 1
 ELSE 0
 END AS 不要食材削除フラグ
,CASE WHEN EXISTS
 (SELECT * FROM [M_中分類] WITH(NOLOCK)
   WHERE EXISTS (SELECT * FROM [M_企業選択] WITH(NOLOCK) WHERE [M_企業選択].[企業CD] = [M_中分類].[企業CD] AND [M_企業選択].[仕入先CD] = [M_仕入先].[仕入先CD])
 )
 THEN 1
 ELSE 0
 END AS 中分類有無
,CASE WHEN EXISTS
 (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
   WHERE EXISTS (SELECT * FROM [M_企業選択] WITH(NOLOCK) WHERE [M_企業選択].[企業CD] = [M_企業仕入先].[企業CD] AND [M_企業選択].[仕入先CD] = [M_企業仕入先].[仕入先CD])
     AND [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
     AND [M_企業仕入先].[食材承認ルート使用有無区分] = 1
 )
 THEN 1
 ELSE 0
 END AS 食材承認ルート使用有無区分
,[M_ｺﾝﾄﾛｰﾙ].[新消費税区分使用ﾌﾗｸﾞ]
,[M_ｺﾝﾄﾛｰﾙ].[伝票明細入力対象使用ﾌﾗｸﾞ]
,CASE WHEN EXISTS
 (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
    WHERE [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
    AND [M_企業仕入先].[店舗毎単価使用区分] = 1
 )
 THEN 1
 ELSE 0
 END AS 店舗毎単価ダウンロードボタン表示有無
 FROM [M_仕入先] WITH(NOLOCK)
 CROSS JOIN [M_ｺﾝﾄﾛｰﾙ]
 LEFT JOIN [MNT_ﾎﾞﾀﾝ制御] WITH(NOLOCK)
   ON [MNT_ﾎﾞﾀﾝ制御].[企業区分] = 2
  AND [MNT_ﾎﾞﾀﾝ制御].[企業CD] = [M_仕入先].[仕入先CD]
 WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
   AND [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayTargetKubun', $mode === 'download' ? 2 : 1);
        if ($kigyoCode) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region [MNT_企業食材一覧表示項目_PHP]の参照処理

    /**
     * 表示項目設定の取得（仕入先設定）
     *
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $mode        表示項目/ download: ダウンロード出力項目
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_Setting(array $settingList, string $mode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[TBL項目名]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,仕入先設定.[表示固定区分]
,仕入先設定.[出力ﾌｫｰﾏｯﾄ]
,仕入先設定.[表示順]
 FROM [M_業者食材一覧表示項目設定] AS 仕入先設定 WITH(NOLOCK)
 INNER JOIN [MNT_業者食材一覧表示項目_PHP]
    AS 標準設定 WITH(NOLOCK)
    ON 標準設定.[項目ID] = 仕入先設定.[項目ID]
 WHERE 仕入先設定.[業者CD] = :shiiresakiCode
 AND 標準設定.表示区分 IN (1, :displayKubun)
 AND 仕入先設定.[表示対象区分] IN (0, :displayTargetKubun)
 AND 仕入先設定.[表示順] > 0
SQL;
        // 発注コントロールデータによる項目の表示
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '0') {
            $sql .= '  AND 標準設定.[特別項目] = 0';
        }
        // 取引設定マスタからN価を使用する設定か取得
        if ($settingList['N価使用'] === '0') {
            $sql .= '  AND 標準設定.[N価項目] = 0';
        }
        // FDB使用区分による項目の表示制御を設定
        if ($settingList['FDB加入区分'] === '0') {
            $sql .= '  AND 標準設定.[FDB項目] = 0';
        }
        // 食材承認ルート使用有無区分 = 0 の場合
        if ($settingList['食材承認ルート使用有無区分'] === '0') {
            $sql .= '  AND 標準設定.[食材承認ﾙｰﾄ項目] = 0';
        }
        // 新消費税区分使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['新消費税区分使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[新消費税区分項目] = 0';
        }
        // 伝票明細入力対象使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['伝票明細入力対象使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[伝票明細入力項目] = 0';
        }
        $sql .= ' ORDER BY 仕入先設定.[表示順],仕入先設定.[項目ID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('displayKubun', $mode === 'download' ? 3 : 2);
        $stmt->bindIntValue('displayTargetKubun', $mode === 'download' ? 2 : 1);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示項目設定の取得（標準設定）
     *
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $mode        表示項目/ download: ダウンロード出力項目
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_Default(array $settingList, string $mode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[TBL項目名]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,標準設定.[表示固定区分]
,標準設定.[出力ﾌｫｰﾏｯﾄ]
,標準設定.[表示順] AS 表示順
 FROM [MNT_業者食材一覧表示項目_PHP] AS 標準設定 WITH(NOLOCK)
 WHERE 標準設定.[表示区分] IN (1, :displayKubun)
 AND 標準設定.[表示対象区分] IN (0, :displayTargetKubun)
 AND 標準設定.[表示順] > 0
SQL;
        // 発注コントロールデータによる項目の表示
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '0') {
            $sql .= '  AND 標準設定.[特別項目] = 0';
        }
        // 取引設定マスタからN価を使用する設定か取得
        if ($settingList['N価使用'] === '0') {
            $sql .= '  AND 標準設定.[N価項目] = 0';
        }
        // FDB使用区分による項目の表示制御を設定
        if ($settingList['FDB加入区分'] === '0') {
            $sql .= '  AND 標準設定.[FDB項目] = 0';
        }
        // 食材承認ルート使用有無区分 = 0 の場合
        if ($settingList['食材承認ルート使用有無区分'] === '0') {
            $sql .= '  AND 標準設定.[食材承認ﾙｰﾄ項目] = 0';
        }
        // 新消費税区分使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['新消費税区分使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[新消費税区分項目] = 0';
        }
        // 伝票明細入力対象使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['伝票明細入力対象使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[伝票明細入力項目] = 0';
        }
        $sql .= ' ORDER BY 標準設定.[表示順],標準設定.[項目ID]';

        if ($mode === 'download') {
            // DL出力項目設定の場合、抽出対象・抽出条件・ソートの全てで[表示順]に代わり、[DL表示順]を参照する
            // ※抽出の項目名は「表示順」のまま
            $sql = str_replace('標準設定.[表示順]', '標準設定.[DL表示順]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayTargetKubun', $mode === 'download' ? 2 : 1);
        $stmt->bindIntValue('displayKubun', $mode === 'download' ? 3 : 2);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示項目設定の取得（全項目）
     *
     * @param array  $settingList 表示制御用の設定リスト
     * @param string $mode        表示項目/ download: ダウンロード出力項目
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_All(array $settingList, string $mode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[TBL項目名]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,標準設定.[表示固定区分]
,標準設定.[出力ﾌｫｰﾏｯﾄ]
 FROM [MNT_業者食材一覧表示項目_PHP] AS 標準設定 WITH(NOLOCK)
 WHERE 標準設定.[表示区分] IN (1, :displayKubun)
 AND 標準設定.[項目ID] > 0
SQL;
        // 発注コントロールデータによる項目の表示
        if ($settingList['発注ｺﾝﾄﾛｰﾙ有無'] === '0') {
            $sql .= '  AND 標準設定.[特別項目] = 0';
        }
        // 取引設定マスタからN価を使用する設定か取得
        if ($settingList['N価使用'] === '0') {
            $sql .= '  AND 標準設定.[N価項目] = 0';
        }
        // FDB使用区分による項目の表示制御を設定
        if ($settingList['FDB加入区分'] === '0') {
            $sql .= '  AND 標準設定.[FDB項目] = 0';
        }
        // 食材承認ルート使用有無区分 = 0 の場合
        if ($settingList['食材承認ルート使用有無区分'] === '0') {
            $sql .= '  AND 標準設定.[食材承認ﾙｰﾄ項目] = 0';
        }
        // 新消費税区分使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['新消費税区分使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[新消費税区分項目] = 0';
        }
        // 伝票明細入力対象使用ﾌﾗｸﾞ = 0 の場合
        if ($settingList['伝票明細入力対象使用ﾌﾗｸﾞ'] === '0') {
            $sql .= '  AND 標準設定.[伝票明細入力項目] = 0';
        }
        $sql .= ' ORDER BY 標準設定.[項目ID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayKubun', $mode === 'download' ? 3 : 2);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region [MNT_企業食材一覧表示項目_PHP_店舗毎]の参照処理

    /**
     * 店舗毎単価の表示項目設定の取得（仕入先設定）
     *
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_Setting_PerTenpo(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 標準設定.[項目ID]
,標準設定.[表示項目名]
,標準設定.[選択必須項目区分]
,標準設定.[項目説明ID]
,仕入先設定.[表示固定区分]
,仕入先設定.[出力ﾌｫｰﾏｯﾄ]
,仕入先設定.[表示順]
 FROM [M_業者食材一覧表示項目設定] AS 仕入先設定 WITH(NOLOCK)
 INNER JOIN [MNT_業者食材一覧表示項目_PHP_店舗毎]
    AS 標準設定 WITH(NOLOCK)
    ON 標準設定.[項目ID] = 仕入先設定.[項目ID]
 WHERE 仕入先設定.[業者CD] = :shiiresakiCode
 AND 仕入先設定.[表示対象区分] = 3
 AND 仕入先設定.[表示順] > 0
 ORDER BY 仕入先設定.[表示順],仕入先設定.[項目ID]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 店舗毎単価の表示項目設定の取得（全項目）
     *
     * @return array 項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowTable_All_PerTenpo(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [項目ID]
,[表示項目名]
,[選択必須項目区分]
,[項目説明ID]
,[出力ﾌｫｰﾏｯﾄ]
,[表示順]
 FROM [MNT_業者食材一覧表示項目_PHP_店舗毎] WITH(NOLOCK)
 WHERE [項目ID] > 0
 ORDER BY [項目ID]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region WM_業者食材一覧の操作関連

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        $sql = <<<SQL
DELETE
FROM
[dbo].[WM_業者食材一覧]
WHERE [dbo].[WM_業者食材一覧].[作成日時] = :createDateTime
AND [dbo].[WM_業者食材一覧].[AspitID] = :aspitID
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $formData       フォーム入力データ
     * @param array  $settingList    表示制御用の設定リスト
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $formData, array $settingList): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $formData, $settingList);
        $rowCount = $stmt->executeSql();
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * [Z_バッチ実行SQL]へのワークテーブル登録SQL登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    表示制御用の設定リスト
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWork(string $createDateTime, array $requestData, array $settingList): string
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        if ($requestData['downloadLogProgramId'] === "tmf490_1") {
            $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $requestData, $settingList);
        } else {
            $stmt = $this->getStmt_insertWorkByCriteria_perTenpo($createDateTime, $requestData);
        }
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * insertWorkTable()用のステートメントを返却する。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面のフォーム入力データ）
     * @param array  $settingList    表示制御用の設定リスト
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria, array $settingList): AspitStatementForBatch
    {
        $isExistSpecialItem = $settingList['発注ｺﾝﾄﾛｰﾙ有無'] > 0;
        $isUseNPrice = ($settingList['N価使用'] > 0);

        $sql = /** @lang text */
            <<<SQLPARTS
INSERT INTO [WM_業者食材一覧]
    ([作成日時]
    ,[AspitID]
    ,[削除予定日付]
    ,[承認区分]
    ,[ｽﾃｰﾀｽ]
    ,[仕入先CD]
    ,[食材ID]
    ,[仕入先食材CD]
    ,[仕入先食材名称]
    ,[仕入先食材カナ名称]
    ,[規格]
    ,[規格カナ名称]
    ,[仕入先大分類CD]
    ,[仕入先中分類CD]
    ,[配送パターンCD]
    ,[配送パターン名称]
    ,[企業CD]
    ,[企業略称]
    ,[企業食材CD]
    ,[企業食材名称]
    ,[企業食材カナ名称]
    ,[大分類CD]
    ,[中分類CD]
    ,[大分類名称]
    ,[中分類名称]
    ,[取扱開始日]
    ,[取扱終了日]
    ,[諸口区分]
    ,[仕入先相場品区分]
    ,[相場品区分]
    ,[仕入先本部旧売価]
    ,[仕入先店舗旧売価]
    ,[仕入先店舗旧単価適用区分]
    ,[仕入先新単価開始日]
    ,[仕入先本部新売価]
    ,[仕入先店舗新売価]
    ,[仕入先店舗新単価適用区分]
    ,[本部旧売価]
    ,[店舗旧売価]
    ,[店舗旧単価適用区分]
    ,[新単価開始日]
    ,[本部新売価]
    ,[店舗新売価]
    ,[店舗新単価適用区分]
    ,[仕入先単価単位]
    ,[仕入先単価単位名称]
    ,[仕入先発注入数]
    ,[仕入先発注単位]
    ,[仕入先発注単位名称]
    ,[仕入先小数発注]
    ,[仕入先消費税区分]
    ,[業者新消費税区分開始日]
    ,[業者新消費税区分]
    ,[仕入先発注区分]
    ,[仕入先物流区分]
    ,[仕入先備考]
    ,[単価単位]
    ,[単価単位名称]
    ,[発注入数]
    ,[発注単位]
    ,[発注単位名称]
    ,[小数発注]
    ,[消費税区分]
    ,[新消費税区分開始日]
    ,[新消費税区分]
    ,[発注区分]
    ,[物流区分]
    ,[備考]
    ,[企業更新フラグ]
    ,[商品情報管理区分]
    ,[温度帯]
    ,[不定貫対象区分]
    ,[伝票明細入力対象区分]
    ,[消費税率区分]
    ,[食材承認ﾙｰﾄCD]
    ,[食材承認ﾙｰﾄ名称]
    ,[添付ﾌｧｲﾙID1]
    ,[添付ﾌｧｲﾙ名称1]
    ,[添付ﾌｧｲﾙID2]
    ,[添付ﾌｧｲﾙ名称2]
    ,[添付ﾌｧｲﾙID3]
    ,[添付ﾌｧｲﾙ名称3]
    ,[追加配送パターンCD1]
    ,[追加配送パターン名称1]
    ,[追加配送パターンCD2]
    ,[追加配送パターン名称2]
    ,[追加配送パターンCD3]
    ,[追加配送パターン名称3]
    ,[追加配送パターンCD4]
    ,[追加配送パターン名称4]
    ,[2価使用区分]
    ,[仕入先本部旧売価2]
    ,[仕入先店舗旧売価2]
    ,[仕入先店舗旧単価適用区分2]
    ,[仕入先新単価開始日2]
    ,[仕入先本部新売価2]
    ,[仕入先店舗新売価2]
    ,[仕入先店舗新単価適用区分2]
    ,[本部旧売価2]
    ,[店舗旧売価2]
    ,[店舗旧単価適用区分2]
    ,[新単価開始日2]
    ,[本部新売価2]
    ,[店舗新売価2]
    ,[店舗新単価適用区分2]
    ,[仕入先発注入数2]
    ,[仕入先発注単位2]
    ,[仕入先発注単位名称2]
    ,[仕入先備考2]
    ,[発注入数2]
    ,[発注単位2]
    ,[発注単位名称2]
    ,[備考2]
    ,[3価使用区分]
    ,[仕入先本部旧売価3]
    ,[仕入先店舗旧売価3]
    ,[仕入先店舗旧単価適用区分3]
    ,[仕入先新単価開始日3]
    ,[仕入先本部新売価3]
    ,[仕入先店舗新売価3]
    ,[仕入先店舗新単価適用区分3]
    ,[本部旧売価3]
    ,[店舗旧売価3]
    ,[店舗旧単価適用区分3]
    ,[新単価開始日3]
    ,[本部新売価3]
    ,[店舗新売価3]
    ,[店舗新単価適用区分3]
    ,[仕入先発注入数3]
    ,[仕入先発注単位3]
    ,[仕入先発注単位名称3]
    ,[仕入先備考3]
    ,[発注入数3]
    ,[発注単位3]
    ,[発注単位名称3]
    ,[備考3]
    ,[単価アンマッチ区分]
    ,[食材FLG]
    ,[大分類FLG]
    ,[中分類FLG]
)
SQLPARTS;

        //---------------------------
        // ここから SELECT 句
        //---------------------------

        $sql .= <<<SQLPARTS
    SELECT DISTINCT
     :createDateTime_1 AS 作成日時
    ,:aspitId AS AspitID
    ,[M_業者企業食材].[削除予定日付]
    ,ISNULL(承認履歴.[ステータス]
           ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > ISNULL([M_業者企業食材].[企業反映日付], '0000/00/00')
            THEN 1
            ELSE 2
            END) AS 承認区分
    ,CASE ISNULL(承認履歴.[ステータス], CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > ISNULL([M_業者企業食材].[企業反映日付], '0000/00/00') THEN 1 ELSE 2 END)
     WHEN 0 THEN 1
     WHEN 1 THEN 1
     WHEN 4 THEN 1
     WHEN 5 THEN 1
     WHEN 6 THEN 1
     WHEN 7 THEN 1
     WHEN 8 THEN 2
     WHEN 9 THEN 2
     WHEN 2 THEN 3
     WHEN 3 THEN 3
     ELSE 0
     END AS ｽﾃｰﾀｽ
    ,[M_業者企業食材].[業者CD] AS 仕入先CD
    ,[M_業者企業食材].[食材ID]
    ,[M_業者企業食材].[業者食材CD] AS 仕入先食材CD
    ,[M_業者企業食材].[業者食材名称] AS 仕入先食材名称
    ,[M_業者企業食材].[業者食材ｶﾅ名称] AS 仕入先食材カナ名称
    ,[M_業者企業食材].[規格]
    ,[M_業者企業食材].[規格ｶﾅ名称] AS 規格カナ名称
    ,[M_業者企業食材].[大分類CD] AS 仕入先大分類CD
    ,[M_業者企業食材].[中分類CD] AS 仕入先中分類CD
    ,[M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
    ,CASE WHEN [M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE [M_仕入先配送パターン].[配送ﾊﾟﾀｰﾝ名称] END AS 配送パターン名称
    ,[M_業者企業食材].[企業CD]
    ,[M_企業].[企業略称]
    ,[M_業者企業食材].[企業食材CD]
    ,CASE WHEN 企業食材.[企業CD] IS NULL
     THEN [M_業者企業食材].[企業食材名称]
     ELSE (CASE WHEN [M_企業仕入先].[業者委任フラグ] = 0
                  OR ([M_企業仕入先].[業者委任フラグ] = 1 AND ([企業反映日付] >= ISNULL([修正日付],[登録日付])))
           THEN 企業食材.[企業食材名称]
           ELSE [M_業者企業食材].[企業食材名称]
           END
          )
     END AS 企業食材名称
    ,CASE WHEN 企業食材.[企業CD] IS NULL
     THEN [M_業者企業食材].[企業食材カナ名称]
     ELSE (CASE WHEN [M_企業仕入先].[業者委任フラグ] = 0
                  OR ([M_企業仕入先].[業者委任フラグ] = 1 AND ([企業反映日付] >= ISNULL([修正日付],[登録日付])))
           THEN 企業食材.[企業食材カナ名称]
           ELSE [M_業者企業食材].[企業食材カナ名称]
           END
          )
     END AS 企業食材カナ名称
    ,企業食材.[大分類CD]
    ,企業食材.[中分類CD]
    ,CASE WHEN 企業食材.[企業CD] IS NULL
     THEN [M_大分類].[大分類名称]
     ELSE (CASE WHEN [M_企業仕入先].[業者委任フラグ] = 0
                  OR ([M_企業仕入先].[業者委任フラグ] = 1 AND ([企業反映日付] >= ISNULL([修正日付],[登録日付])))
           THEN 企業食材.[大分類名称]
           ELSE [M_大分類].[大分類名称]
           END
          )
     END AS 大分類名称
    ,CASE WHEN 企業食材.[企業CD] IS NULL
     THEN [M_中分類].[中分類名称]
     ELSE (CASE WHEN [M_企業仕入先].[業者委任フラグ] = 0
                  OR ([M_企業仕入先].[業者委任フラグ] = 1 AND ([企業反映日付] >= ISNULL([修正日付],[登録日付])))
           THEN 企業食材.[中分類名称]
           ELSE [M_中分類].[中分類名称]
           END
          )
     END AS 中分類名称
    ,CASE WHEN [M_業者企業食材].[取扱開始日] IS NULL OR [M_業者企業食材].[取扱開始日] = '' THEN '0000/00/00' ELSE [M_業者企業食材].[取扱開始日] END AS 取扱開始日
    ,CASE WHEN [M_業者企業食材].[取扱終了日] IS NULL OR [M_業者企業食材].[取扱終了日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[取扱終了日] END AS 取扱終了日
    ,[M_業者企業食材].[諸口区分]
    ,[M_業者企業食材].[業者相場品区分] AS 仕入先相場品区分
    ,[M_業者企業食材].[相場品区分]

    ,[M_業者企業食材].[業者本部旧売価] AS 仕入先本部旧売価
    ,[M_業者企業食材].[業者店舗旧売価] AS 仕入先店舗旧売価
    ,[M_業者企業食材].[業者店舗旧単価適用区分] AS 仕入先店舗旧単価適用区分
    ,CASE WHEN [M_業者企業食材].[業者新単価開始日] IS NULL OR [M_業者企業食材].[業者新単価開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[業者新単価開始日] END AS 仕入先新単価開始日
    ,[M_業者企業食材].[業者本部新売価] AS 仕入先本部新売価
    ,[M_業者企業食材].[業者店舗新売価] AS 仕入先店舗新売価
    ,[M_業者企業食材].[業者店舗新単価適用区分] AS 仕入先店舗新単価適用区分
    ,[M_業者企業食材].[本部旧売価]
    ,[M_業者企業食材].[店舗旧売価]
    ,[M_業者企業食材].[店舗旧単価適用区分]
    ,CASE WHEN [M_業者企業食材].[新単価開始日] IS NULL OR [M_業者企業食材].[新単価開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[新単価開始日] END AS 新単価開始日
    ,[M_業者企業食材].[本部新売価]
    ,[M_業者企業食材].[店舗新売価]
    ,[M_業者企業食材].[店舗新単価適用区分]

    ,[M_業者企業食材].[業者単価単位] AS 仕入先単価単位
    ,単価単位.[単位名称] AS 仕入先単価単位名称
    ,[M_業者企業食材].[業者発注入数] AS 仕入先発注入数
    ,[M_業者企業食材].[業者発注単位] AS 仕入先発注単位
    ,発注単位.[単位名称] AS 仕入先発注単位名称
    ,[M_業者企業食材].[業者小数発注] AS 仕入先小数発注
    ,[M_業者企業食材].[業者消費税区分] AS 仕入先消費税区分
    ,CASE WHEN [M_業者企業食材].[業者新消費税区分開始日] IS NULL OR [M_業者企業食材].[業者新消費税区分開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[業者新消費税区分開始日] END AS 業者新消費税区分開始日
    ,[M_業者企業食材].[業者新消費税区分]
    ,[M_業者企業食材].[業者発注区分] AS 仕入先発注区分
    ,[M_業者企業食材].[業者物流区分] AS 仕入先物流区分
    ,[M_業者企業食材].[業者備考] AS 仕入先備考
    ,[M_業者企業食材].[単価単位]
    ,企業単価単位.[単位名称] AS 単価単位名称
    ,[M_業者企業食材].[発注入数]
    ,[M_業者企業食材].[発注単位]
    ,企業発注単位.[単位名称] AS 発注単位名称
    ,[M_業者企業食材].[小数発注]
    ,[M_業者企業食材].[消費税区分]
    ,CASE WHEN [M_業者企業食材].[新消費税区分開始日] IS NULL OR [M_業者企業食材].[新消費税区分開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[新消費税区分開始日] END AS 新消費税区分開始日
    ,[M_業者企業食材].[新消費税区分]
    ,[M_業者企業食材].[発注区分]
    ,[M_業者企業食材].[物流区分]
    ,[M_業者企業食材].[備考]

    ,[M_業者企業食材].[企業更新フラグ]
    ,[M_業者企業食材].[商品情報管理区分]
    ,[M_業者企業食材].[温度帯]
    ,[M_業者企業食材].[不定貫対象区分]
    ,[M_業者企業食材].[伝票明細入力対象区分]
    ,[M_業者企業食材].[消費税率区分]
    ,[M_業者企業食材].[食材承認ﾙｰﾄCD]
    ,[M_食材承認ﾙｰﾄ].[食材承認ﾙｰﾄ名]
    ,[M_業者企業食材].[添付ﾌｧｲﾙID1]
    ,[添付ﾌｧｲﾙ1].[表示ファイル名] AS 添付ﾌｧｲﾙ名称1
    ,[M_業者企業食材].[添付ﾌｧｲﾙID2]
    ,[添付ﾌｧｲﾙ2].[表示ファイル名] AS 添付ﾌｧｲﾙ名称2
    ,[M_業者企業食材].[添付ﾌｧｲﾙID3]
    ,[添付ﾌｧｲﾙ3].[表示ファイル名] AS 添付ﾌｧｲﾙ名称3
SQLPARTS;
        //・追加配送パターン
        if ($isExistSpecialItem) {
            //特別使用フラグ = 1 の場合
            $sql .= <<<SQLPARTS
    ,TBL_追加配送ﾊﾟﾀｰﾝ.[追加配送ﾊﾟﾀｰﾝCD1]
    ,TBL_追加配送ﾊﾟﾀｰﾝ名称.[追加配送ﾊﾟﾀｰﾝ名称1]
    ,TBL_追加配送ﾊﾟﾀｰﾝ.[追加配送ﾊﾟﾀｰﾝCD2]
    ,TBL_追加配送ﾊﾟﾀｰﾝ名称.[追加配送ﾊﾟﾀｰﾝ名称2]
    ,TBL_追加配送ﾊﾟﾀｰﾝ.[追加配送ﾊﾟﾀｰﾝCD3]
    ,TBL_追加配送ﾊﾟﾀｰﾝ名称.[追加配送ﾊﾟﾀｰﾝ名称3]
    ,TBL_追加配送ﾊﾟﾀｰﾝ.[追加配送ﾊﾟﾀｰﾝCD4]
    ,TBL_追加配送ﾊﾟﾀｰﾝ名称.[追加配送ﾊﾟﾀｰﾝ名称4]
SQLPARTS;
        } else {
            $sql .= <<<SQLPARTS
    ,NULL AS [追加配送パターンCD1]
    ,NULL AS [追加配送パターン名称1]
    ,NULL AS [追加配送パターンCD2]
    ,NULL AS [追加配送パターン名称2]
    ,NULL AS [追加配送パターンCD3]
    ,NULL AS [追加配送パターン名称3]
    ,NULL AS [追加配送パターンCD4]
    ,NULL AS [追加配送パターン名称4]
SQLPARTS;
        }
        //・２価系項目
        if ($isUseNPrice) {
            //N価使用フラグ = 1 の場合
            $sql .= <<<SQLPARTS
    ,CASE WHEN 業者企業食材_２価.[本部旧売価] IS NULL THEN 0 ELSE 1 END AS [2価使用区分]
    ,業者企業食材_２価.[業者本部旧売価] AS 仕入先本部旧売価2
    ,業者企業食材_２価.[業者店舗旧売価] AS 仕入先店舗旧売価2
    ,業者企業食材_２価.[業者店舗旧単価適用区分] AS 仕入先店舗旧単価適用区分2
    ,CASE WHEN [M_業者企業食材].[業者新単価開始日] IS NULL OR [M_業者企業食材].[業者新単価開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[業者新単価開始日] END AS 仕入先新単価開始日2
    ,業者企業食材_２価.[業者本部新売価] AS 仕入先本部新売価2
    ,業者企業食材_２価.[業者店舗新売価] AS 仕入先店舗新売価2
    ,業者企業食材_２価.[業者店舗新単価適用区分] AS 仕入先店舗新単価適用区分2
    ,業者企業食材_２価.[本部旧売価] AS 本部旧売価2
    ,業者企業食材_２価.[店舗旧売価] AS 店舗旧売価2
    ,業者企業食材_２価.[店舗旧単価適用区分] AS 店舗旧単価適用区分2
    ,CASE WHEN [M_業者企業食材].[新単価開始日] IS NULL OR [M_業者企業食材].[新単価開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[新単価開始日] END AS 新単価開始日2
    ,業者企業食材_２価.[本部新売価] AS 本部新売価2
    ,業者企業食材_２価.[店舗新売価] AS 店舗新売価2
    ,業者企業食材_２価.[店舗新単価適用区分] AS 店舗新単価適用区分2
    ,業者企業食材_２価.[業者発注入数] AS 仕入先発注入数2
    ,業者企業食材_２価.[業者発注単位] AS 仕入先発注単位2
    ,発注単位_２価.[単位名称] AS 仕入先発注単位名称2
    ,業者企業食材_２価.[業者備考] AS 仕入先備考2
    ,業者企業食材_２価.[発注入数] AS 発注入数2
    ,業者企業食材_２価.[発注単位] AS 発注単位2
    ,企業発注単位_２価.[単位名称] AS 発注単位名称2
    ,業者企業食材_２価.[備考] AS 備考2
SQLPARTS;
        } else {
            $sql .= <<<SQLPARTS
    ,0 AS [2価使用区分]
    ,NULL AS [仕入先本部旧売価2]
    ,NULL AS [仕入先店舗旧売価2]
    ,NULL AS [仕入先店舗旧単価適用区分2]
    ,NULL AS [仕入先新単価開始日2]
    ,NULL AS [仕入先本部新売価2]
    ,NULL AS [仕入先店舗新売価2]
    ,NULL AS [仕入先店舗新単価適用区分2]
    ,NULL AS [本部旧売価2]
    ,NULL AS [店舗旧売価2]
    ,NULL AS [店舗旧単価適用区分2]
    ,NULL AS [新単価開始日2]
    ,NULL AS [本部新売価2]
    ,NULL AS [店舗新売価2]
    ,NULL AS [店舗新単価適用区分2]
    ,NULL AS [仕入先発注入数2]
    ,NULL AS [仕入先発注単位2]
    ,NULL AS [仕入先発注単位名称2]
    ,NULL AS [仕入先備考2]
    ,NULL AS [発注入数2]
    ,NULL AS [発注単位2]
    ,NULL AS [発注単位名称2]
    ,NULL AS [備考2]
SQLPARTS;
        }

        //・３価系項目
        if ($isUseNPrice) {
            $sql .= <<<SQLPARTS
    ,CASE WHEN 業者企業食材_３価.[本部旧売価] IS NULL THEN 0 ELSE 1 END AS [3価使用区分]
    ,業者企業食材_３価.[業者本部旧売価] AS 仕入先本部旧売価3
    ,業者企業食材_３価.[業者店舗旧売価] AS 仕入先店舗旧売価3
    ,業者企業食材_３価.[業者店舗旧単価適用区分] AS 仕入先店舗旧単価適用区分3
    ,CASE WHEN [M_業者企業食材].[業者新単価開始日] IS NULL OR [M_業者企業食材].[業者新単価開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[業者新単価開始日] END AS 仕入先新単価開始日3
    ,業者企業食材_３価.[業者本部新売価] AS 仕入先本部新売価3
    ,業者企業食材_３価.[業者店舗新売価] AS 仕入先店舗新売価3
    ,業者企業食材_３価.[業者店舗新単価適用区分] AS 仕入先店舗新単価適用区分3
    ,業者企業食材_３価.[本部旧売価] AS 本部旧売価3
    ,業者企業食材_３価.[店舗旧売価] AS 店舗旧売価3
    ,業者企業食材_３価.[店舗旧単価適用区分] AS 店舗旧単価適用区分3
    ,CASE WHEN [M_業者企業食材].[新単価開始日] IS NULL OR [M_業者企業食材].[新単価開始日] = '' THEN '9999/99/99' ELSE [M_業者企業食材].[新単価開始日] END AS 新単価開始日3
    ,業者企業食材_３価.[本部新売価] AS 本部新売価3
    ,業者企業食材_３価.[店舗新売価] AS 店舗新売価3
    ,業者企業食材_３価.[店舗新単価適用区分] AS 店舗新単価適用区分3
    ,業者企業食材_３価.[業者発注入数] AS 仕入先発注入数3
    ,業者企業食材_３価.[業者発注単位] AS 仕入先発注単位3
    ,発注単位_３価.[単位名称] AS 仕入先発注単位名称3
    ,業者企業食材_３価.[業者備考] AS 仕入先備考3
    ,業者企業食材_３価.[発注入数] AS 発注入数3
    ,業者企業食材_３価.[発注単位] AS 発注単位3
    ,企業発注単位_３価.[単位名称] AS 発注単位名称3
    ,業者企業食材_３価.[備考] AS 備考3
SQLPARTS;
        } else {
            $sql .= <<<SQLPARTS
    ,0 AS [3価使用区分]
    ,NULL AS [仕入先本部旧売価3]
    ,NULL AS [仕入先店舗旧売価3]
    ,NULL AS [仕入先店舗旧単価適用区分3]
    ,NULL AS [仕入先新単価開始日3]
    ,NULL AS [仕入先本部新売価3]
    ,NULL AS [仕入先店舗新売価3]
    ,NULL AS [仕入先店舗新単価適用区分3]
    ,NULL AS [本部旧売価3]
    ,NULL AS [店舗旧売価3]
    ,NULL AS [店舗旧単価適用区分3]
    ,NULL AS [新単価開始日3]
    ,NULL AS [本部新売価3]
    ,NULL AS [店舗新売価3]
    ,NULL AS [店舗新単価適用区分3]
    ,NULL AS [仕入先発注入数3]
    ,NULL AS [仕入先発注単位3]
    ,NULL AS [仕入先発注単位名称3]
    ,NULL AS [仕入先備考3]
    ,NULL AS [発注入数3]
    ,NULL AS [発注単位3]
    ,NULL AS [発注単位名称3]
    ,NULL AS [備考3]
SQLPARTS;
        }
        //・単価アンマッチ区分
        if ($isUseNPrice) {
            $sql .= <<<'SQLPARTS'
    ,CASE WHEN
     (
           [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]
        OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]
        OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]
        OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]
        OR [M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]
        OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]
        OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]
     )
     OR
     (     業者企業食材_２価.[業者本部旧売価] <> 業者企業食材_２価.[本部旧売価]
        OR 業者企業食材_２価.[業者本部新売価] <> 業者企業食材_２価.[本部新売価]
        OR 業者企業食材_２価.[業者店舗旧売価] <> 業者企業食材_２価.[店舗旧売価]
        OR 業者企業食材_２価.[業者店舗新売価] <> 業者企業食材_２価.[店舗新売価]
        OR 業者企業食材_２価.[業者店舗旧単価適用区分] <> 業者企業食材_２価.[店舗旧単価適用区分]
        OR 業者企業食材_２価.[業者店舗新単価適用区分] <> 業者企業食材_２価.[店舗新単価適用区分]
     )
     OR
     (     業者企業食材_３価.[業者本部旧売価] <> 業者企業食材_３価.[本部旧売価]
        OR 業者企業食材_３価.[業者本部新売価] <> 業者企業食材_３価.[本部新売価]
        OR 業者企業食材_３価.[業者店舗旧売価] <> 業者企業食材_３価.[店舗旧売価]
        OR 業者企業食材_３価.[業者店舗新売価] <> 業者企業食材_３価.[店舗新売価]
        OR 業者企業食材_３価.[業者店舗旧単価適用区分] <> 業者企業食材_３価.[店舗旧単価適用区分]
        OR 業者企業食材_３価.[業者店舗新単価適用区分] <> 業者企業食材_３価.[店舗新単価適用区分]
     )
     THEN 1
     ELSE 0
     END AS 単価アンマッチ区分
SQLPARTS;
        } else {
            $sql .= <<<SQLPARTS
    ,CASE WHEN
     (
           [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]
        OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]
        OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]
        OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]
        OR [M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]
        OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]
        OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]
     )
     THEN 1
     ELSE 0
     END AS 単価アンマッチ区分
SQLPARTS;
        }
        //・食材FLG・大分類FLG・中分類FLG
        $sql .= <<<SQLPARTS
    ,CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 AND [企業更新ﾌﾗｸﾞ] = 1
     THEN CASE WHEN [M_業者企業食材].[企業食材名称] = 企業食材.[企業食材名称]
          THEN ''
          ELSE 'different'
          END
     ELSE ''
     END 食材FLG
    ,CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 AND [企業更新ﾌﾗｸﾞ] = 1
     THEN CASE WHEN [M_大分類].[大分類名称] = 企業食材.[大分類名称]
          THEN ''
          ELSE 'different'
          END
     ELSE ''
     END AS 大分類FLG
    ,CASE WHEN [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 1 AND [企業更新ﾌﾗｸﾞ] = 1
     THEN CASE WHEN [M_中分類].[中分類名称] = 企業食材.[中分類名称]
          THEN ''
          ELSE 'different'
          END
     ELSE ''
     END AS 中分類FLG
SQLPARTS;

        //---------------------------
        // ここから FROM 句
        //---------------------------

        $sql .= <<<SQLPARTS
    FROM [M_業者企業食材] WITH(NOLOCK)
    LEFT JOIN [M_企業] WITH(NOLOCK)
           ON [M_企業].[企業CD] = [M_業者企業食材].[企業CD]
    LEFT JOIN [M_単位]
      AS 単価単位 WITH(NOLOCK)
      ON 単価単位.[単位CD] = [M_業者企業食材].[業者単価単位]
    LEFT JOIN [M_単位]
      AS 発注単位 WITH(NOLOCK)
      ON 発注単位.[単位CD] = [M_業者企業食材].[業者発注単位]
    LEFT JOIN [M_単位]
      AS 企業単価単位 WITH(NOLOCK)
      ON 企業単価単位.[単位CD] = [M_業者企業食材].[単価単位]
    LEFT JOIN [M_単位]
      AS 企業発注単位 WITH(NOLOCK)
      ON 企業発注単位.[単位CD] = [M_業者企業食材].[発注単位]
    LEFT JOIN [M_大分類] WITH(NOLOCK)
      ON [M_大分類].[企業CD] = [M_業者企業食材].[企業CD]
     AND [M_大分類].[大分類CD] = [M_業者企業食材].[大分類CD]
    LEFT JOIN [M_中分類] WITH(NOLOCK)
      ON [M_中分類].[企業CD] = [M_業者企業食材].[企業CD]
     AND [M_中分類].[大分類CD] = [M_業者企業食材].[大分類CD]
     AND [M_中分類].[中分類CD] = [M_業者企業食材].[中分類CD]

    LEFT JOIN [M_食材承認ﾙｰﾄ] WITH(NOLOCK)
      ON [M_業者企業食材].[企業CD] = [M_食材承認ﾙｰﾄ].[企業CD]
     AND [M_業者企業食材].[食材承認ﾙｰﾄCD] = [M_食材承認ﾙｰﾄ].[食材承認ﾙｰﾄCD]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ]
      AS 添付ﾌｧｲﾙ1 WITH(NOLOCK)
      ON 添付ﾌｧｲﾙ1.[添付ﾌｧｲﾙID] = [M_業者企業食材].[添付ﾌｧｲﾙID1]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ]
      AS 添付ﾌｧｲﾙ2 WITH(NOLOCK)
      ON 添付ﾌｧｲﾙ2.[添付ﾌｧｲﾙID] = [M_業者企業食材].[添付ﾌｧｲﾙID2]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ]
      AS 添付ﾌｧｲﾙ3 WITH(NOLOCK)
      ON 添付ﾌｧｲﾙ3.[添付ﾌｧｲﾙID] = [M_業者企業食材].[添付ﾌｧｲﾙID3]

    LEFT JOIN
    (SELECT
        [M_企業食材].*
       ,[M_大分類].[大分類名称]
       ,[M_中分類].[中分類名称]
      FROM [M_企業食材] WITH(NOLOCK)
      LEFT JOIN [M_大分類] WITH(NOLOCK)
        ON [M_大分類].[企業CD] = [M_企業食材].[企業CD]
       AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
      LEFT JOIN [M_中分類] WITH(NOLOCK)
        ON [M_中分類].[企業CD] = [M_企業食材].[企業CD]
       AND [M_中分類].[大分類CD] = [M_企業食材].[大分類CD]
       AND [M_中分類].[中分類CD] = [M_企業食材].[中分類CD]
    ) AS 企業食材
      ON 企業食材.[企業CD] = [M_業者企業食材].[企業CD]
     AND 企業食材.[企業食材CD] = [M_業者企業食材].[企業食材CD]

SQLPARTS;
        if ($isUseNPrice) {
            //N価使用フラグ = 1 の場合
            $sql .= <<<SQLPARTS
    LEFT JOIN [M_業者企業食材_単価]
      AS 業者企業食材_２価 WITH(NOLOCK)
      ON 業者企業食材_２価.[食材ID] = [M_業者企業食材].[食材ID]
     AND 業者企業食材_２価.[食材ID枝番] = 2
    LEFT JOIN [M_単位]
      AS 発注単位_２価 WITH(NOLOCK)
      ON 発注単位_２価.[単位CD] = 業者企業食材_２価.[業者発注単位]
     AND 業者企業食材_２価.[食材ID枝番] = 2
    LEFT JOIN [M_単位]
      AS 企業発注単位_２価 WITH(NOLOCK)
      ON 企業発注単位_２価.[単位CD] = 業者企業食材_２価.[発注単位]
     AND 業者企業食材_２価.[食材ID枝番] = 2

    LEFT JOIN [M_業者企業食材_単価]
      AS 業者企業食材_３価 WITH(NOLOCK)
      ON 業者企業食材_３価.[食材ID] = [M_業者企業食材].[食材ID]
     AND 業者企業食材_３価.[食材ID枝番] = 3
    LEFT JOIN [M_単位]
      AS 発注単位_３価 WITH(NOLOCK)
      ON 発注単位_３価.[単位CD] = 業者企業食材_３価.[業者発注単位]
     AND 業者企業食材_３価.[食材ID枝番] = 3
    LEFT JOIN [M_単位]
      AS 企業発注単位_３価 WITH(NOLOCK)
      ON 企業発注単位_３価.[単位CD] = 業者企業食材_３価.[発注単位]
     AND 業者企業食材_３価.[食材ID枝番] = 3

SQLPARTS;
        }
        $sql .= <<<SQLPARTS
    LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
      ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
     AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]

    LEFT JOIN [M_仕入先配送パターン] WITH(NOLOCK)
      ON [M_仕入先配送パターン].[企業CD] = [M_業者企業食材].[企業CD]
     AND [M_仕入先配送パターン].[仕入先CD] = [M_業者企業食材].[業者CD]
     AND [M_仕入先配送パターン].[配送パターンCD] = [M_業者企業食材].[配送パターンCD]

    LEFT JOIN
    (SELECT [食材ID], MAX([ステータス]) AS ステータス
       FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
      WHERE NOT EXISTS
        (SELECT *
           FROM [M_業者企業食材_承認履歴] AS TMP
          WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
            AND TMP.[更新日時] > [M_業者企業食材_承認履歴].[更新日時]
        )
      GROUP BY [食材ID], [更新日時]
    ) AS 承認履歴
      ON 承認履歴.[食材ID] = [M_業者企業食材].[食材ID]

    LEFT JOIN
    (SELECT
         [食材ID]
        ,coalesce([1],null) AS 追加配送ﾊﾟﾀｰﾝCD1
        ,coalesce([2],null) AS 追加配送ﾊﾟﾀｰﾝCD2
        ,coalesce([3],null) AS 追加配送ﾊﾟﾀｰﾝCD3
        ,coalesce([4],null) AS 追加配送ﾊﾟﾀｰﾝCD4
       FROM
        (SELECT
             ROW_NUMBER() OVER(PARTITION BY [食材ID] ORDER BY [配送ﾊﾟﾀｰﾝCD]) num
            ,[食材ID]
            ,[配送ﾊﾟﾀｰﾝCD]
           FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
        ) AS p
        PIVOT ( MIN([配送ﾊﾟﾀｰﾝCD]) FOR num IN ([1],[2],[3],[4]) ) Base
    ) AS TBL_追加配送ﾊﾟﾀｰﾝ
      ON TBL_追加配送ﾊﾟﾀｰﾝ.[食材ID] = [M_業者企業食材].[食材ID]

    LEFT JOIN
    (SELECT
        [食材ID]
        ,coalesce([1],null) AS 追加配送ﾊﾟﾀｰﾝ名称1
        ,coalesce([2],null) AS 追加配送ﾊﾟﾀｰﾝ名称2
        ,coalesce([3],null) AS 追加配送ﾊﾟﾀｰﾝ名称3
        ,coalesce([4],null) AS 追加配送ﾊﾟﾀｰﾝ名称4
        FROM
        (SELECT
             ROW_NUMBER() OVER(PARTITION BY A.[食材ID] ORDER BY A.[配送ﾊﾟﾀｰﾝCD]) num
            ,A.[食材ID]
            ,B.[配送ﾊﾟﾀｰﾝ名称]
            FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] AS A WITH(NOLOCK)
            LEFT JOIN M_仕入先配送ﾊﾟﾀｰﾝ AS B WITH(NOLOCK)
             ON A.[企業CD] = B.[企業CD]
            AND A.[仕入先CD] = B.[仕入先CD]
            AND A.[配送ﾊﾟﾀｰﾝCD] = B.[配送ﾊﾟﾀｰﾝCD]
        ) AS p
        PIVOT ( MIN([配送ﾊﾟﾀｰﾝ名称]) FOR num IN ([1],[2],[3],[4]) ) Base
    ) AS TBL_追加配送ﾊﾟﾀｰﾝ名称
      ON TBL_追加配送ﾊﾟﾀｰﾝ名称.[食材ID] = M_業者企業食材.[食材ID]

SQLPARTS;

        //---------------------------
        // ここから WHERE 句
        //---------------------------
        //以下WHERE句
        $sql .= ' WHERE [M_業者企業食材].[業者CD] = :shiiresakiCode';

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo'] !== '0') {
            //企業名指定あり時
            $sql .= ' AND [M_業者企業食材].[企業CD] = :kigyoCode';
        }

        //--------------------
        // 大分類名
        //--------------------
        if ($criteria['daibunrui']) {
            $sql .= ' AND ISNULL(企業食材.[大分類CD], [M_業者企業食材].[大分類CD]) = :daibunruiCode';
        }

        //--------------------
        // 中分類名
        //--------------------
        if ($criteria['chubunrui']) {
            $sql .= ' AND ISNULL(企業食材.[中分類CD], [M_業者企業食材].[中分類CD]) = :chubunruiCode';
        }

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //値指定かつ食材コード入力あり時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] = :shokuzaiCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeList'] !== '') {
                    //複数指定かつ食材コード入力あり時
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameterList[] = ':shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        }
                        $sql .= ' AND [M_業者企業食材].[業者食材CD] IN (' . implode(', ', $parameterList) . ')';
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //前方一致かつ食材コード入力あり時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] LIKE :shokuzaiCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //範囲指定かつ食材コードFROM入力時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] >= :shokuzaiCodeFrom';
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    //範囲指定かつ食材コードTO入力時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] <= :shokuzaiCodeTo';
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            $queryList = [];
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $queryList[] = " ([M_業者企業食材].[業者食材名称] LIKE :shokuzaiName_$suffix
                              OR  [M_業者企業食材].[業者食材ｶﾅ名称] LIKE :shokuzaiKana_$suffix) ";
            }
            if ($queryList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $queryList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $queryList) . ')';
                }
            }
        }

        //--------------------
        // 配送パターン
        //--------------------
        if ($this->notEmpty($criteria['haisouPattern'])) {
            $sql .= ' AND ([M_業者企業食材].[配送パターンCD] = :haisouPattern_1
                       OR EXISTS (SELECT * FROM [M_仕入先追加配送パターン] WITH(NOLOCK)
                                   WHERE [食材ID] = [M_業者企業食材].[食材ID]
                                     AND [配送パターンCD] = :haisouPattern_2
                                 )
                          )';
        }

        //--------------------
        // 対象期間
        //--------------------
        $dateBaseDateFrom = $criteria['dateBaseDateFrom'];
        $dateBaseDateTo = $criteria['dateBaseDateTo'];
        if ($this->notEmpty($dateBaseDateFrom)) {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND (ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) BETWEEN :dateBaseDateFrom_1 AND :dateBaseDateTo_1
                             OR [M_業者企業食材].[企業反映日付] BETWEEN :dateBaseDateFrom_2 AND :dateBaseDateTo_2)';
            } else {
                $sql .= ' AND (ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) >= :dateBaseDateFrom_1
                             OR [M_業者企業食材].[企業反映日付] >= :dateBaseDateFrom_2)';
            }
        } else {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND (ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) <= :dateBaseDateTo_1
                             OR [M_業者企業食材].[企業反映日付] <= :dateBaseDateTo_2)';
            }
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
                //取扱食材「取扱中」選択時
                $sql .= ' AND [M_業者企業食材].[取扱終了日] >= :today';
                break;
            case '2':
                //取扱食材「取扱終了」選択時
                $sql .= ' AND [M_業者企業食材].[取扱終了日] < :today';
                break;
        }

        //--------------------
        // 食材絞込条件1
        //--------------------
        if ($criteria['isYetShoninShokuzai'] || $criteria['isShoninShokuzai'] || $criteria['isRefusedShokuzai']) {
            $statusList = [];
            if ($criteria['isYetShoninShokuzai']) {
                //・企業にて未承認の食材を表示
                $statusList[] = 'NULL';
                $statusList[] = ShoninStatus::UNAPPROVED_INSERT;
                $statusList[] = ShoninStatus::UNAPPROVED_UPDATE;
            }
            if ($criteria['isShoninShokuzai']) {
                //・企業にて承認済みの食材を表示
                $statusList[] = ShoninStatus::APPROVED;
                $statusList[] = ShoninStatus::CONFIRMED;
            }
            if ($criteria['isRefusedShokuzai']) {
                //・企業にて却下の食材を表示
                $statusList[] = ShoninStatus::REJECTED_INSERT;
                $statusList[] = ShoninStatus::REJECTED_UPDATE;
            }
            if ($statusList) {
                $sql .= " AND ISNULL(承認履歴.[ステータス],
                              CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > ISNULL([M_業者企業食材].[企業反映日付],'0000/00/00')
                              THEN 1
                              ELSE 2
                              END) IN (" . implode(', ', $statusList) . ")";
            }
        }

        //--------------------
        // 食材絞込条件2
        //--------------------
        if ($criteria['isYetConfirmedShokuzai'] === '1') {
            //「企業にて更新の食材で未確認の食材を表示」にチェックあり
            $sql .= ' AND [企業更新ﾌﾗｸﾞ] = 1';
        }

        //--------------------
        // 食材絞込条件3
        //--------------------
        if ($criteria['isUnmatchedShokuzai'] === '1') {
            //単価アンマッチ区分にチェックあり
            if ($isUseNPrice) {
                //N価使用ﾌﾗｸﾞ = 1
                $sql .= ' AND
    (
     (
           [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]
        OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]
        OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]
        OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]
        OR [M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]
        OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]
        OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]
     )
     OR
     (     業者企業食材_２価.[業者本部旧売価] <> 業者企業食材_２価.[本部旧売価]
        OR 業者企業食材_２価.[業者本部新売価] <> 業者企業食材_２価.[本部新売価]
        OR 業者企業食材_２価.[業者店舗旧売価] <> 業者企業食材_２価.[店舗旧売価]
        OR 業者企業食材_２価.[業者店舗新売価] <> 業者企業食材_２価.[店舗新売価]
        OR 業者企業食材_２価.[業者店舗旧単価適用区分] <> 業者企業食材_２価.[店舗旧単価適用区分]
        OR 業者企業食材_２価.[業者店舗新単価適用区分] <> 業者企業食材_２価.[店舗新単価適用区分]
     )
     OR
     (     業者企業食材_３価.[業者本部旧売価] <> 業者企業食材_３価.[本部旧売価]
        OR 業者企業食材_３価.[業者本部新売価] <> 業者企業食材_３価.[本部新売価]
        OR 業者企業食材_３価.[業者店舗旧売価] <> 業者企業食材_３価.[店舗旧売価]
        OR 業者企業食材_３価.[業者店舗新売価] <> 業者企業食材_３価.[店舗新売価]
        OR 業者企業食材_３価.[業者店舗旧単価適用区分] <> 業者企業食材_３価.[店舗旧単価適用区分]
        OR 業者企業食材_３価.[業者店舗新単価適用区分] <> 業者企業食材_３価.[店舗新単価適用区分]
     )
    )';


            } else {
                $sql .= ' AND
     (
           [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]
        OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]
        OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]
        OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]
        OR [M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]
        OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]
        OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]
     )
     ';
            }
        }

        //--------------------
        // 食材絞込条件4
        //--------------------
        if ($criteria['isTankaZeroShokuzai'] === '1') {
            //単価０円分の食材の表示 がチェックの場合
            $sql .= ' AND (
                                [M_業者企業食材].[業者本部旧売価] = 0
                                OR
                                ([M_業者企業食材].[業者本部新売価] = 0 AND [M_業者企業食材].[業者新単価開始日] <> \'9999/99/99\')
                          )';
        }

        //--------------------
        // 添付ファイル
        //--------------------
        if (!empty($criteria['attachFile']) && $criteria['attachFile'] > 0) {
            if ($criteria['attachFile'] === '1') {
                $sql .= " AND (M_業者企業食材.[添付ﾌｧｲﾙID1] > 0 OR M_業者企業食材.[添付ﾌｧｲﾙID2] > 0 OR M_業者企業食材.[添付ﾌｧｲﾙID3] > 0) ";
            } else {
                $sql .= " AND (ISNULL(M_業者企業食材.[添付ﾌｧｲﾙID1], 0) = 0 AND ISNULL(M_業者企業食材.[添付ﾌｧｲﾙID2], 0) = 0 AND ISNULL(M_業者企業食材.[添付ﾌｧｲﾙID3], 0) = 0) ";
            }
        }

        //--------------------
        // 削除予定食材
        //--------------------
        switch ($criteria['deleteExpectedFood']) {
            case ExistsFilter::NOT_EXISTS:
                //削除予定食材を対象としない
                $sql .= " AND M_業者企業食材.[削除予定日付] = '9999/99/99'";
                break;
            case ExistsFilter::EXISTS:
                //削除予定食材のみを対象とする
                $sql .= " AND M_業者企業食材.[削除予定日付] <> '9999/99/99'";
                break;
            default:
                //全て
                break;
        }

        //プリペアドステートメント（※タイムアウトを90秒に指定）
        $stmt = $this->prepareForBatch($sql, 90);

        //バインド
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo']) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 大分類名
        //--------------------
        if ($criteria['daibunrui']) {
            $stmt->bindIntValue('daibunruiCode', $criteria['daibunrui']);
        }

        //--------------------
        // 中分類名
        //--------------------
        if ($criteria['chubunrui']) {
            $stmt->bindIntValue('chubunruiCode', $criteria['chubunrui']);
        }

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $stmt->bindStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameter = 'shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $stmt->bindStrValue($parameter, $shokuzaiCodeList[$idx]);
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $stmt->bindStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $stmt->bindStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameter = 'shokuzaiName_' . $suffix;
                $parameterKana = 'shokuzaiKana_' . $suffix;
                $shokuzaiNameLike = $this->formatToFuzzySearch($shokuzaiNameList[$idx]);
                $stmt->bindStrValue($parameter, $shokuzaiNameLike);
                $stmt->bindStrValue($parameterKana, $shokuzaiNameLike);
            }
        }

        //--------------------
        // 配送パターン
        //--------------------
        if ($this->notEmpty($criteria['haisouPattern'])) {
            $stmt->bindIntValue('haisouPattern_1', $criteria['haisouPattern']);
            $stmt->bindIntValue('haisouPattern_2', $criteria['haisouPattern']);
        }

        //--------------------
        // 対象期間
        //--------------------
        if ($this->notEmpty($dateBaseDateFrom)) {
            //対象期間FROM指定あり時
            $stmt->bindStrValue('dateBaseDateFrom_1', $dateBaseDateFrom . ' 00:00:00');
            $stmt->bindStrValue('dateBaseDateFrom_2', $dateBaseDateFrom . ' 00:00:00');
        }
        if ($this->notEmpty($dateBaseDateTo)) {
            //対象期間TO指定あり時
            $stmt->bindStrValue('dateBaseDateTo_1', $dateBaseDateTo . ' 99:99:99');
            $stmt->bindStrValue('dateBaseDateTo_2', $dateBaseDateTo . ' 99:99:99');
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
            case '2':
                $stmt->bindStrValue('today', date_create('today')->format(DateTimeUtility::DATE));
                break;
        }
        return $stmt;
    }

    /**
     * insertWorkTable()用のステートメントを返却する。(店舗毎単価DL専用)
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面のフォーム入力データ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria_perTenpo(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        $sql = /** @lang text */
            <<<SQLPARTS
INSERT INTO [WM_業者食材一覧_店舗毎]
    ([作成日時]
    ,[AspitID]
    ,[仕入先CD]
    ,[食材ID]
    ,[仕入先食材CD]
    ,[企業CD]
    ,[企業食材CD]
    ,[店舗CD]
    ,[適用開始日]
    ,[適用終了日]
    ,[仕入先適用開始日]
    ,[仕入先適用終了日]
    ,[仕入先新単価開始日]
    ,[仕入先本部旧売価]
    ,[仕入先本部新売価]
    ,[仕入先店舗旧売価]
    ,[仕入先店舗旧単価適用区分]
    ,[仕入先店舗新単価適用区分]
    ,[新単価開始日]
    ,[本部旧売価]
    ,[本部新売価]
    ,[店舗旧売価]
    ,[店舗新売価]
    ,[店舗旧単価適用区分]
    ,[店舗新単価適用区分]
)
SQLPARTS;

        //---------------------------
        // ここから SELECT 句
        //---------------------------

        $sql .= <<<SQLPARTS
    SELECT DISTINCT
     :createDateTime_1 AS 作成日時
    ,:aspitId AS AspitID
    , [M_業者企業食材].[業者CD] AS 仕入先CD
    , [M_業者企業食材_店舗毎].[食材ID]
    , [M_業者企業食材].[業者食材CD] AS 仕入先食材CD
    , [M_業者企業食材].[企業CD]
    , [M_業者企業食材].[企業食材CD]
    , [M_業者企業食材_店舗毎].[店舗CD]
    , CASE
        WHEN [M_業者企業食材_店舗毎].[適用開始日] IS NULL
        OR [M_業者企業食材_店舗毎].[適用開始日] = ''
            THEN '0000/00/00'
        ELSE [M_業者企業食材_店舗毎].[適用開始日]
        END AS 適用開始日
    , CASE
        WHEN [M_業者企業食材_店舗毎].[適用終了日] IS NULL
        OR [M_業者企業食材_店舗毎].[適用終了日] = ''
            THEN '9999/99/99'
        ELSE [M_業者企業食材_店舗毎].[適用終了日]
        END AS 適用終了日
    , CASE
        WHEN [M_業者企業食材_店舗毎].[業者適用開始日] IS NULL
        OR [M_業者企業食材_店舗毎].[業者適用開始日] = ''
            THEN '0000/00/00'
        ELSE [M_業者企業食材_店舗毎].[業者適用開始日]
        END AS 仕入先適用開始日
    , CASE
        WHEN [M_業者企業食材_店舗毎].[業者適用終了日] IS NULL
        OR [M_業者企業食材_店舗毎].[業者適用終了日] = ''
            THEN '9999/99/99'
        ELSE [M_業者企業食材_店舗毎].[業者適用終了日]
        END AS 仕入先適用終了日
    , CASE
        WHEN [M_業者企業食材_店舗毎].[業者新単価開始日] IS NULL
        OR [M_業者企業食材_店舗毎].[業者新単価開始日] = ''
            THEN '9999/99/99'
        ELSE [M_業者企業食材_店舗毎].[業者新単価開始日]
        END AS 仕入先新単価開始日
    , [M_業者企業食材_店舗毎].[業者本部旧売価] AS 仕入先本部旧売価
    , [M_業者企業食材_店舗毎].[業者本部新売価] AS 仕入先本部新売価
    , [M_業者企業食材_店舗毎].[業者店舗旧売価] AS 仕入先店舗旧売価
    , [M_業者企業食材_店舗毎].[業者店舗新売価] AS 仕入先店舗新売価
    , [M_業者企業食材_店舗毎].[業者店舗旧単価適用区分] AS 仕入先店舗旧単価適用区分
    , [M_業者企業食材_店舗毎].[業者店舗新単価適用区分] AS 仕入先店舗新単価適用区分
    , CASE
        WHEN [M_業者企業食材_店舗毎].[新単価開始日] IS NULL
        OR [M_業者企業食材_店舗毎].[新単価開始日] = ''
            THEN '9999/99/99'
        ELSE [M_業者企業食材_店舗毎].[新単価開始日]
        END AS 新単価開始日
    , [M_業者企業食材_店舗毎].[本部旧売価]
    , [M_業者企業食材_店舗毎].[本部新売価]
    , [M_業者企業食材_店舗毎].[店舗旧売価]
    , [M_業者企業食材_店舗毎].[店舗新売価]
    , [M_業者企業食材_店舗毎].[店舗旧単価適用区分]
    , [M_業者企業食材_店舗毎].[店舗新単価適用区分]
SQLPARTS;

        //---------------------------
        // ここから FROM 句
        //---------------------------

        $sql .= <<<SQLPARTS
FROM
    [M_業者企業食材_店舗毎] WITH (NOLOCK)
    LEFT JOIN [M_業者企業食材] WITH (NOLOCK)
        ON [M_業者企業食材].[食材ID] = [M_業者企業食材_店舗毎].[食材ID]
    INNER JOIN M_企業
        ON M_企業.企業CD = M_業者企業食材.企業CD
    LEFT JOIN [M_大分類] WITH (NOLOCK)
        ON [M_大分類].[企業CD] = [M_業者企業食材].[企業CD]
        AND [M_大分類].[大分類CD] = [M_業者企業食材].[大分類CD]
    LEFT JOIN [M_中分類] WITH (NOLOCK)
        ON [M_中分類].[企業CD] = [M_業者企業食材].[企業CD]
        AND [M_中分類].[大分類CD] = [M_業者企業食材].[大分類CD]
        AND [M_中分類].[中分類CD] = [M_業者企業食材].[中分類CD]
    LEFT JOIN [M_食材承認ﾙｰﾄ] WITH (NOLOCK)
        ON [M_業者企業食材].[企業CD] = [M_食材承認ﾙｰﾄ].[企業CD]
        AND [M_業者企業食材].[食材承認ﾙｰﾄCD] = [M_食材承認ﾙｰﾄ].[食材承認ﾙｰﾄCD]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ1 WITH (NOLOCK)
        ON 添付ﾌｧｲﾙ1.[添付ﾌｧｲﾙID] = [M_業者企業食材].[添付ﾌｧｲﾙID1]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ2 WITH (NOLOCK)
        ON 添付ﾌｧｲﾙ2.[添付ﾌｧｲﾙID] = [M_業者企業食材].[添付ﾌｧｲﾙID2]
    LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ3 WITH (NOLOCK)
        ON 添付ﾌｧｲﾙ3.[添付ﾌｧｲﾙID] = [M_業者企業食材].[添付ﾌｧｲﾙID3]
    LEFT JOIN (
        SELECT
            [M_企業食材].*
            , [M_大分類].[大分類名称]
            , [M_中分類].[中分類名称]
        FROM
            [M_企業食材] WITH (NOLOCK)
            LEFT JOIN [M_大分類] WITH (NOLOCK)
                ON [M_大分類].[企業CD] = [M_企業食材].[企業CD]
                AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
            LEFT JOIN [M_中分類] WITH (NOLOCK)
                ON [M_中分類].[企業CD] = [M_企業食材].[企業CD]
                AND [M_中分類].[大分類CD] = [M_企業食材].[大分類CD]
                AND [M_中分類].[中分類CD] = [M_企業食材].[中分類CD]
    ) AS 企業食材
        ON 企業食材.[企業CD] = [M_業者企業食材].[企業CD]
        AND 企業食材.[企業食材CD] = [M_業者企業食材].[企業食材CD]
    LEFT JOIN [M_企業仕入先] WITH (NOLOCK)
        ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
        AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
    LEFT JOIN [M_仕入先配送パターン] WITH (NOLOCK)
        ON [M_仕入先配送パターン].[企業CD] = [M_業者企業食材].[企業CD]
        AND [M_仕入先配送パターン].[仕入先CD] = [M_業者企業食材].[業者CD]
        AND [M_仕入先配送パターン].[配送パターンCD] = [M_業者企業食材].[配送パターンCD]
    LEFT JOIN (
        SELECT
            [食材ID]
            , MAX([ステータス]) AS ステータス
        FROM
            [M_業者企業食材_承認履歴] WITH (NOLOCK)
        WHERE
            NOT EXISTS (
                SELECT
                    *
                FROM
                    [M_業者企業食材_承認履歴] AS TMP
                WHERE
                    TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
                    AND TMP.[更新日時] > [M_業者企業食材_承認履歴].[更新日時]
            )
        GROUP BY
            [食材ID]
            , [更新日時]
    ) AS 承認履歴
        ON 承認履歴.[食材ID] = [M_業者企業食材].[食材ID]
SQLPARTS;

        //---------------------------
        // ここから WHERE 句
        //---------------------------
        //以下WHERE句
        $sql .= ' WHERE [M_業者企業食材].[業者CD] = :shiiresakiCode';

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo'] !== '0') {
            //企業名指定あり時
            $sql .= ' AND [M_業者企業食材].[企業CD] = :kigyoCode';
        }

        //--------------------
        // 大分類名
        //--------------------
        if ($criteria['daibunrui']) {
            $sql .= ' AND ISNULL(企業食材.[大分類CD], [M_業者企業食材].[大分類CD]) = :daibunruiCode';
        }

        //--------------------
        // 中分類名
        //--------------------
        if ($criteria['chubunrui']) {
            $sql .= ' AND ISNULL(企業食材.[中分類CD], [M_業者企業食材].[中分類CD]) = :chubunruiCode';
        }

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //値指定かつ食材コード入力あり時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] = :shokuzaiCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeList'] !== '') {
                    //複数指定かつ食材コード入力あり時
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameterList[] = ':shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        }
                        $sql .= ' AND [M_業者企業食材].[業者食材CD] IN (' . implode(', ', $parameterList) . ')';
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //前方一致かつ食材コード入力あり時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] LIKE :shokuzaiCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //範囲指定かつ食材コードFROM入力時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] >= :shokuzaiCodeFrom';
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    //範囲指定かつ食材コードTO入力時
                    $sql .= ' AND [M_業者企業食材].[業者食材CD] <= :shokuzaiCodeTo';
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            $queryList = [];
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $queryList[] = " ([M_業者企業食材].[業者食材名称] LIKE :shokuzaiName_$suffix
                              OR  [M_業者企業食材].[業者食材ｶﾅ名称] LIKE :shokuzaiKana_$suffix) ";
            }
            if ($queryList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $queryList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $queryList) . ')';
                }
            }
        }

        //--------------------
        // 配送パターン
        //--------------------
        if ($this->notEmpty($criteria['haisouPattern'])) {
            $sql .= ' AND ([M_業者企業食材].[配送パターンCD] = :haisouPattern_1
                       OR EXISTS (SELECT * FROM [M_仕入先追加配送パターン] WITH(NOLOCK)
                                   WHERE [食材ID] = [M_業者企業食材].[食材ID]
                                     AND [配送パターンCD] = :haisouPattern_2
                                 )
                          )';
        }

        //--------------------
        // 対象期間
        //--------------------
        $dateBaseDateFrom = $criteria['dateBaseDateFrom'];
        $dateBaseDateTo = $criteria['dateBaseDateTo'];
        if ($this->notEmpty($dateBaseDateFrom)) {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND (ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) BETWEEN :dateBaseDateFrom_1 AND :dateBaseDateTo_1
                             OR [M_業者企業食材].[企業反映日付] BETWEEN :dateBaseDateFrom_2 AND :dateBaseDateTo_2)';
            } else {
                $sql .= ' AND (ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) >= :dateBaseDateFrom_1
                             OR [M_業者企業食材].[企業反映日付] >= :dateBaseDateFrom_2)';
            }
        } else {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND (ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) <= :dateBaseDateTo_1
                             OR [M_業者企業食材].[企業反映日付] <= :dateBaseDateTo_2)';
            }
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
                //取扱食材「取扱中」選択時
                $sql .= ' AND [M_業者企業食材].[取扱終了日] >= :today';
                break;
            case '2':
                //取扱食材「取扱終了」選択時
                $sql .= ' AND [M_業者企業食材].[取扱終了日] < :today';
                break;
        }

        //--------------------
        // 食材絞込条件1
        //--------------------
        if ($criteria['isYetShoninShokuzai'] || $criteria['isShoninShokuzai'] || $criteria['isRefusedShokuzai']) {
            $statusList = [];
            if ($criteria['isYetShoninShokuzai']) {
                //・企業にて未承認の食材を表示
                $statusList[] = 'NULL';
                $statusList[] = ShoninStatus::UNAPPROVED_INSERT;
                $statusList[] = ShoninStatus::UNAPPROVED_UPDATE;
            }
            if ($criteria['isShoninShokuzai']) {
                //・企業にて承認済みの食材を表示
                $statusList[] = ShoninStatus::APPROVED;
                $statusList[] = ShoninStatus::CONFIRMED;
            }
            if ($criteria['isRefusedShokuzai']) {
                //・企業にて却下の食材を表示
                $statusList[] = ShoninStatus::REJECTED_INSERT;
                $statusList[] = ShoninStatus::REJECTED_UPDATE;
            }
            if ($statusList) {
                $sql .= " AND ISNULL(承認履歴.[ステータス],
                              CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > ISNULL([M_業者企業食材].[企業反映日付],'0000/00/00')
                              THEN 1
                              ELSE 2
                              END) IN (" . implode(', ', $statusList) . ")";
            }
        }

        //--------------------
        // 食材絞込条件2
        //--------------------
        if ($criteria['isYetConfirmedShokuzai'] === '1') {
            //「企業にて更新の食材で未確認の食材を表示」にチェックあり
            $sql .= ' AND [企業更新ﾌﾗｸﾞ] = 1';
        }

        //--------------------
        // 食材絞込条件3
        //--------------------
        if ($criteria['isUnmatchedShokuzai'] === '1') {
            //単価アンマッチ区分にチェックあり
            $sql .= ' AND
     (
           [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]
        OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]
        OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]
        OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]
        OR [M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]
        OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]
        OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]
     )
     ';

        }

        //--------------------
        // 食材絞込条件4
        //--------------------
        if ($criteria['isTankaZeroShokuzai'] === '1') {
            //単価０円分の食材の表示 がチェックの場合
            $sql .= ' AND (
                                [M_業者企業食材].[業者本部旧売価] = 0
                                OR
                                ([M_業者企業食材].[業者本部新売価] = 0 AND [M_業者企業食材].[業者新単価開始日] <> \'9999/99/99\')
                          )';
        }

        //--------------------
        // 添付ファイル
        //--------------------
        if (!empty($criteria['attachFile']) && $criteria['attachFile'] > 0) {
            if ($criteria['attachFile'] === '1') {
                $sql .= " AND (M_業者企業食材.[添付ﾌｧｲﾙID1] > 0 OR M_業者企業食材.[添付ﾌｧｲﾙID2] > 0 OR M_業者企業食材.[添付ﾌｧｲﾙID3] > 0) ";
            } else {
                $sql .= " AND (ISNULL(M_業者企業食材.[添付ﾌｧｲﾙID1], 0) = 0 AND ISNULL(M_業者企業食材.[添付ﾌｧｲﾙID2], 0) = 0 AND ISNULL(M_業者企業食材.[添付ﾌｧｲﾙID3], 0) = 0) ";
            }
        }

        //--------------------
        // 削除予定食材
        //--------------------
        switch ($criteria['deleteExpectedFood']) {
            case ExistsFilter::NOT_EXISTS:
                //削除予定食材を対象としない
                $sql .= " AND M_業者企業食材.[削除予定日付] = '9999/99/99'";
                break;
            case ExistsFilter::EXISTS:
                //削除予定食材のみを対象とする
                $sql .= " AND M_業者企業食材.[削除予定日付] <> '9999/99/99'";
                break;
            default:
                //全て
                break;
        }

        //プリペアドステートメント（※タイムアウトを90秒に指定）
        $stmt = $this->prepareForBatch($sql, 90);

        //バインド
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo']) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 大分類名
        //--------------------
        if ($criteria['daibunrui']) {
            $stmt->bindIntValue('daibunruiCode', $criteria['daibunrui']);
        }

        //--------------------
        // 中分類名
        //--------------------
        if ($criteria['chubunrui']) {
            $stmt->bindIntValue('chubunruiCode', $criteria['chubunrui']);
        }

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $stmt->bindStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameter = 'shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $stmt->bindStrValue($parameter, $shokuzaiCodeList[$idx]);
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $stmt->bindStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $stmt->bindStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameter = 'shokuzaiName_' . $suffix;
                $parameterKana = 'shokuzaiKana_' . $suffix;
                $shokuzaiNameLike = $this->formatToFuzzySearch($shokuzaiNameList[$idx]);
                $stmt->bindStrValue($parameter, $shokuzaiNameLike);
                $stmt->bindStrValue($parameterKana, $shokuzaiNameLike);
            }
        }

        //--------------------
        // 配送パターン
        //--------------------
        if ($this->notEmpty($criteria['haisouPattern'])) {
            $stmt->bindIntValue('haisouPattern_1', $criteria['haisouPattern']);
            $stmt->bindIntValue('haisouPattern_2', $criteria['haisouPattern']);
        }

        //--------------------
        // 対象期間
        //--------------------
        if ($this->notEmpty($dateBaseDateFrom)) {
            //対象期間FROM指定あり時
            $stmt->bindStrValue('dateBaseDateFrom_1', $dateBaseDateFrom . ' 00:00:00');
            $stmt->bindStrValue('dateBaseDateFrom_2', $dateBaseDateFrom . ' 00:00:00');
        }
        if ($this->notEmpty($dateBaseDateTo)) {
            //対象期間TO指定あり時
            $stmt->bindStrValue('dateBaseDateTo_1', $dateBaseDateTo . ' 99:99:99');
            $stmt->bindStrValue('dateBaseDateTo_2', $dateBaseDateTo . ' 99:99:99');
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
            case '2':
                $stmt->bindStrValue('today', date_create('today')->format(DateTimeUtility::DATE));
                break;
        }
        return $stmt;
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $sortKey        並び替えの第一項目（初回ワーク作成時は省略）
     * @param string $sortSequence   $sortKeyの並び替え方向（初回ワーク作成時は省略）
     * @return void
     * @throws AspitDatabaseException
     */
    private function updateWorkRowNumber(string $createDateTime, string $sortKey = '', string $sortSequence = ''): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_業者食材一覧] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [作成日時]
,[AspitID]
,[食材ID]
,ROW_NUMBER() OVER (ORDER BY [企業CD],[仕入先食材CD],[仕入先食材名称]) AS 行番号
 FROM [WM_業者食材一覧]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
) AS TMP
 WHERE [WM_業者食材一覧].[作成日時] = TMP.[作成日時]
 AND [WM_業者食材一覧].[AspitID] = TMP.[AspitID]
 AND [WM_業者食材一覧].[食材ID] = TMP.[食材ID]
SQL;
        if ($sortKey && $sortSequence) {
            $search = 'ORDER BY [企業CD],[仕入先食材CD],[仕入先食材名称]';
            $replace = "ORDER BY $sortKey $sortSequence,[企業CD],[仕入先食材CD],[仕入先食材名称]";
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルを更新する
     *
     * @param array $formData フォーム入力データ
     * @throws AspitDatabaseException        DBエラー発生時
     */
    public function updateWorkByMeisaiData(array $formData)
    {
        $maxKey = (int)$formData['key'];
        for ($key = 0; $key <= $maxKey; $key++) {
            // 削除チェックの状態をワークに保存する
            $this->updateWorkTableDeleteCheck($formData, $key);
            // 確認チェックの状態をワークに保存する
            $this->updateWorkTableConfirmFlag($formData, $key);
        }

        if ($formData['sortKey'] !== '') {
            //ソート
            $sortKey = $this->selectRowName($formData['sortKey']);
            if (!$sortKey) {
                return;
            }
            $this->updateWorkRowNumber($formData['createDateTime'], $sortKey, $formData['sortSequence']);
        }

    }

    /**
     * 削除予定チェックの状態を保存する
     *
     * @param array $formData フォーム入力データ
     * @param int   $key      処理対象行識別用
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkTableDeleteCheck(array $formData, int $key)
    {
        $formData += [
            'shokuzaiId_' . $key => '',
            'deleteFlag_' . $key => 0,
        ];
        if ($this->notEmpty($formData['shokuzaiId_' . $key])) {
            //※削除チェックボックスがある場合のみ、食材IDあり
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_業者食材一覧] SET
 [削除チェック] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [食材ID] = :shokuzaiId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('deleteFlag', $formData['deleteFlag_' . $key]);
            $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindIntValue('shokuzaiId', $formData['shokuzaiId_' . $key]);
            //更新処理
            $stmt->executeSql();
        }
    }

    /**
     * 確認チェックの状態を保存する
     *
     * @param array $formData フォーム入力データ
     * @param int   $key      処理対象行識別用
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkTableConfirmFlag(array $formData, int $key)
    {
        $formData += [
            'shokuzaiId_' . $key  => '',
            'confirmFlag_' . $key => 0,
        ];
        if ($this->notEmpty($formData['shokuzaiId_' . $key])) {
            //※確認チェックボックスがある場合のみ、食材IDあり
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_業者食材一覧] SET
 [確認ﾌﾗｸﾞ] = :confirmFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [食材ID] = :shokuzaiId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('confirmFlag', $formData['confirmFlag_' . $key]);
            $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindIntValue('shokuzaiId', $formData['shokuzaiId_' . $key]);
            //更新処理
            $stmt->executeSql();
        }
    }

    /**
     * TBL項目名の取得
     * （任意の値が入力されるのを防ぐ）
     *
     * @param string $key 項目名
     * @return string     $result 項目名
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectRowName(string $key): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 TBL項目名
 FROM MNT_業者食材一覧表示項目_PHP WITH(NOLOCK)
 WHERE TBL項目名 = :key
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('key', $key);
        //ページ制御取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }


    /**
     * 削除予定食材の有無を確認する
     *
     * @param string $createDateTime [WM_業者食材一覧].[作成日時]
     * @return bool 削除予定食材の有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkDeleteExpected(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [削除予定日付] < '9999/99/99'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }


    /**
     * 企業更新食材の有無を確認する
     *
     * @param string $createDateTime [WM_業者食材一覧].[作成日時]
     * @return bool 企業更新食材の有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkKigyoUpdate(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業更新ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 削除チェックがページ外にあるかどうかを確認する
     *
     * @param string     $createDateTime [WM_業者食材一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableDeleteCheck(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [削除チェック] = 1
   AND NOT ([行番号] BETWEEN :rowNumberFrom AND :rowNumberTo)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 確認チェックがページ外にあるかどうかを確認する
     *
     * @param string     $createDateTime [WM_業者食材一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableConfirmFlag(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [確認ﾌﾗｸﾞ] = 1
   AND NOT ([行番号] BETWEEN :rowNumberFrom AND :rowNumberTo)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 明細画面表示用のデータ取得
     * @param string     $createDateTime 更新日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 明細表示するデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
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
 [作成日時]
,[AspitID]
,[削除予定日付]
,[確認ﾌﾗｸﾞ]
,[ｽﾃｰﾀｽ]
,[仕入先CD]
,[食材ID]
,[仕入先食材CD]
,ISNULL([仕入先食材名称], '') AS 仕入先食材名称
,ISNULL([仕入先食材ｶﾅ名称], '') AS 仕入先食材ｶﾅ名称
,[規格]
,[規格ｶﾅ名称]
,[仕入先大分類CD]
,[仕入先中分類CD]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
,[企業CD]
,[企業略称]
,[企業食材CD]
,[企業食材名称]
,[企業食材ｶﾅ名称]
,[大分類CD]
,[中分類CD]
,[大分類名称]
,[中分類名称]
,[取扱開始日]
,[取扱終了日]
,[諸口区分]
,[仕入先相場品区分]
,[相場品区分]
,[仕入先本部旧売価]
,CASE [仕入先店舗旧単価適用区分] WHEN 0 THEN [仕入先本部旧売価] * (100 + [仕入先店舗旧売価]) / 100 WHEN 1 THEN [仕入先本部旧売価] + [仕入先店舗旧売価] ELSE [仕入先店舗旧売価] END AS 仕入先店舗旧売価
,[仕入先店舗旧売価] AS ワーク仕入先店舗旧売価
,[仕入先店舗旧単価適用区分]
,[仕入先新単価開始日]
,[仕入先本部新売価]
,CASE [仕入先店舗新単価適用区分] WHEN 0 THEN [仕入先本部新売価] * (100 + [仕入先店舗新売価]) / 100 WHEN 1 THEN [仕入先本部新売価] + [仕入先店舗新売価] ELSE [仕入先店舗新売価] END AS 仕入先店舗新売価
,[仕入先店舗新売価] AS ワーク仕入先店舗新売価
,[仕入先店舗新単価適用区分]
,[仕入先本部旧売価2]
,CASE [仕入先店舗旧単価適用区分2] WHEN 0 THEN [仕入先本部旧売価2] * (100 + [仕入先店舗旧売価2]) / 100 WHEN 1 THEN [仕入先本部旧売価2] + [仕入先店舗旧売価2] ELSE [仕入先店舗旧売価2] END AS 仕入先店舗旧売価2
,[仕入先店舗旧売価2] AS ワーク仕入先店舗旧売価2
,[仕入先店舗旧単価適用区分2]
,[仕入先本部新売価2]
,CASE [仕入先店舗新単価適用区分2] WHEN 0 THEN [仕入先本部新売価2] * (100 + [仕入先店舗新売価2]) / 100 WHEN 1 THEN [仕入先本部新売価2] + [仕入先店舗新売価2] ELSE [仕入先店舗新売価2] END AS 仕入先店舗新売価2
,[仕入先店舗新売価2] AS ワーク仕入先店舗新売価2
,[仕入先店舗新単価適用区分2]
,[仕入先本部旧売価3]
,CASE [仕入先店舗旧単価適用区分3] WHEN 0 THEN [仕入先本部旧売価3] * (100 + [仕入先店舗旧売価3]) / 100 WHEN 1 THEN [仕入先本部旧売価3] + [仕入先店舗旧売価3] ELSE [仕入先店舗旧売価3] END AS 仕入先店舗旧売価3
,[仕入先店舗旧売価3] AS ワーク仕入先店舗旧売価3
,[仕入先店舗旧単価適用区分3]
,[仕入先本部新売価3]
,CASE [仕入先店舗新単価適用区分3] WHEN 0 THEN [仕入先本部新売価3] * (100 + [仕入先店舗新売価3]) / 100 WHEN 1 THEN [仕入先本部新売価3] + [仕入先店舗新売価3] ELSE [仕入先店舗新売価3] END AS 仕入先店舗新売価3
,[仕入先店舗新売価3] AS ワーク仕入先店舗新売価3
,[仕入先店舗新単価適用区分3]
,[本部旧売価]
,CASE [店舗旧単価適用区分] WHEN 0 THEN [本部旧売価] * (100 + [店舗旧売価]) / 100 WHEN 1 THEN [本部旧売価] + [店舗旧売価] ELSE [店舗旧売価] END AS 店舗旧売価
,[店舗旧売価] AS ワーク店舗旧売価
,[店舗旧単価適用区分]
,[新単価開始日]
,[本部新売価]
,CASE [店舗新単価適用区分] WHEN 0 THEN [本部新売価] * (100 + [店舗新売価]) / 100 WHEN 1 THEN [本部新売価] + [店舗新売価] ELSE [店舗新売価] END AS 店舗新売価
,[店舗新売価] AS ワーク店舗新売価
,[店舗新単価適用区分]
,[本部旧売価2]
,CASE [店舗旧単価適用区分2] WHEN 0 THEN [本部旧売価2] * (100 + [店舗旧売価2]) / 100 WHEN 1 THEN [本部旧売価2] + [店舗旧売価2] ELSE [店舗旧売価2] END AS 店舗旧売価2
,[店舗旧売価2] AS ワーク店舗旧売価2
,[店舗旧単価適用区分2]
,[本部新売価2]
,CASE [店舗新単価適用区分2] WHEN 0 THEN [本部新売価2] * (100 + [店舗新売価2]) / 100 WHEN 1 THEN [本部新売価2] + [店舗新売価2] ELSE [店舗新売価2] END AS 店舗新売価2
,[店舗新売価2] AS ワーク店舗新売価2
,[店舗新単価適用区分2]
,[本部旧売価3]
,CASE [店舗旧単価適用区分3] WHEN 0 THEN [本部旧売価3] * (100 + [店舗旧売価3]) / 100 WHEN 1 THEN [本部旧売価3] + [店舗旧売価3] ELSE [店舗旧売価3] END AS 店舗旧売価3
,[店舗旧売価3] AS ワーク店舗旧売価3
,[店舗旧単価適用区分3]
,[本部新売価3]
,CASE [店舗新単価適用区分3] WHEN 0 THEN [本部新売価3] * (100 + [店舗新売価3]) / 100 WHEN 1 THEN [本部新売価3] + [店舗新売価3] ELSE [店舗新売価3] END AS 店舗新売価3
,[店舗新売価3] AS ワーク店舗新売価3
,[店舗新単価適用区分3]
,[仕入先単価単位]
,[仕入先単価単位名称]
,[仕入先発注入数]
,[仕入先発注単位]
,[仕入先発注単位名称]
,[仕入先発注入数2]
,[仕入先発注単位2]
,[仕入先発注単位名称2]
,[仕入先発注入数3]
,[仕入先発注単位3]
,[仕入先発注単位名称3]
,[仕入先小数発注]
,[仕入先消費税区分]
,[仕入先発注区分]
,[仕入先物流区分]
,[単価単位]
,[単価単位名称]
,[発注入数]
,[発注単位]
,[発注単位名称]
,[発注入数2]
,[発注単位2]
,[発注単位名称2]
,[発注入数3]
,[発注単位3]
,[発注単位名称3]
,[小数発注]
,[消費税区分]
,[発注区分]
,[物流区分]
,[追加配送ﾊﾟﾀｰﾝCD1]
,[追加配送ﾊﾟﾀｰﾝ名称1]
,[追加配送ﾊﾟﾀｰﾝCD2]
,[追加配送ﾊﾟﾀｰﾝ名称2]
,[追加配送ﾊﾟﾀｰﾝCD3]
,[追加配送ﾊﾟﾀｰﾝ名称3]
,[追加配送ﾊﾟﾀｰﾝCD4]
,[追加配送ﾊﾟﾀｰﾝ名称4]
,[企業更新ﾌﾗｸﾞ]
,[商品情報管理区分]
,[承認区分]
,[単価ｱﾝﾏｯﾁ区分]
,[食材FLG]
,[大分類FLG]
,[中分類FLG]
,[2価使用区分]
,[3価使用区分]
,[備考]
,[仕入先備考]
,[備考2]
,[仕入先備考2]
,[備考3]
,[仕入先備考3]
,[温度帯]
,[不定貫対象区分]
,[伝票明細入力対象区分]
,[消費税率区分]
,[新消費税区分開始日]
,[業者新消費税区分開始日]
,[新消費税区分]
,[業者新消費税区分]
,[食材承認ﾙｰﾄCD]
,[食材承認ﾙｰﾄ名称]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ名称1]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ名称2]
,[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ名称3]
,[行番号]
,[削除チェック]
 FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //画面表示用の'shokuzai-cell-class'の設定
        $rowCount = count($data);
        for ($idx = 0; $idx < $rowCount; $idx++) {
            $cssClass = Tmf490ColumnDefine::getCssClass($data[$idx]);
            $data[$idx]['shokuzai-cell-class'] = $cssClass;
        }
        $pagingData->data = $data;

        return $pagingData;
    }

    //endregion

    //region Tmf490の画面アクション処理用

    /**
     * 削除予定の解除
     *
     * @param string $createDateTime [WM_業者食材一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateCancelDelete(string $createDateTime)
    {
        //SQL構築（処理重複（削除）チェック）
        $sql = <<<SQL
SELECT TOP 1
 [食材ID]
,[仕入先食材CD]
 FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [削除チェック] = 1
   AND NOT EXISTS
(SELECT * FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[食材ID] = [WM_業者食材一覧].[食材ID]
)
 ORDER BY
 [食材ID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $list = $stmt->selectArrayData();
        if ($list) {
            //削除済みエラー
            $shokuzaiCode = $list[0]['仕入先食材CD'];
            throw new AspitDatabaseException($this->getMessage(CODE_DELETED, '仕入先食材コード', $shokuzaiCode), CODE_DELETED);
        }

        //SQL構築（処理重複（更新）チェック）
        $sql = <<<SQL
SELECT TOP 1 * FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [削除チェック] = 1
   AND EXISTS
(SELECT * FROM [M_業者企業食材]
 WHERE [M_業者企業食材].[食材ID] = [WM_業者食材一覧].[食材ID]
   AND [M_業者企業食材].[最終更新日付] > [WM_業者食材一覧].[作成日時]
)
 ORDER BY
 [食材ID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //存在チェック
        if ($stmt->selectExistData()) {
            //更新済みエラー
            throw new AspitDatabaseException($this->getMessage(CODE_UPDATED), CODE_UPDATED);
        }


        //----------------------------------------------------------------------------
        // ★注意★
        // [M_業者企業食材]のトリガーを1レコードずつ起動するため、UPDATEを１食材ずつ実行する
        //----------------------------------------------------------------------------
        //SQL構築（削除予定解除の処理対象取得）
        $sql = <<<SQL
SELECT
 [食材ID]
 FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [削除チェック] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //１項目の全行取得
        $list = $stmt->selectFirstCol();

        //SQL構築（[M_業者企業食材]の削除予定解除）
        $sql = <<<SQL
UPDATE [M_業者企業食材] SET
 [最終更新ﾕｰｻﾞID] = :userId
,[最終更新日付] = Replace(CONVERT(VARCHAR, GETDATE(), 120),'-','/')
,[最終更新利用者区分] = :userType
,[最終更新ｽﾃｰﾀｽ] = 10
,[削除予定日付] = '9999/99/99'
 WHERE [食材ID] = :shokuzaiId
SQL;
        foreach ($list as $shokuzaiId) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindIntValue('userType', $this->getAspitSession()->logonUserType());
            $stmt->bindStrValue('shokuzaiId', $shokuzaiId);
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * 更新対象の食材情報リスト取得処理（確認ボタンによる更新処理用）
     *
     * @param string $createDateTime [WM_業者食材一覧].[作成日時]
     * @return array 更新対象の食材情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiList_updateConfirm(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [仕入先CD]
,[食材ID]
,[仕入先食材CD]
,[企業CD]
 FROM [WM_業者食材一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [確認ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 更新対象の食材情報リスト取得処理（企業情報上書更新処理用）
     *
     * @return array 更新対象の食材情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiList_updateKigyoInfo(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [業者CD] AS 仕入先CD
,[食材ID]
,[業者食材CD] AS 仕入先食材CD
,[企業CD]
 FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [業者CD] = :shiiresakiCode
 AND [企業更新ﾌﾗｸﾞ] = 1
 AND ISNULL([業者食材CD], '') <> ''
 AND ISNULL([業者食材名称], '') <> ''
 AND ISNULL([業者食材ｶﾅ名称], '') <> ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_業者企業食材]の業者項目更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $shokuzaiId     食材ID
     * @return int 更新行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateGyoshaColumns_GyoshaKigyoShokuzai(string $updateDateTime, string $shokuzaiId): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材] SET
 [企業更新ﾌﾗｸﾞ] = 0
,[企業食材名称] = TMP.更新_企業食材名称
,[企業食材ｶﾅ名称] = TMP.更新_企業食材ｶﾅ名称
,[大分類CD] = TMP.更新_大分類CD
,[中分類CD] = TMP.更新_中分類CD
,[業者新単価開始日] = TMP.[新単価開始日]
,[業者本部旧売価] = TMP.[本部旧売価]
,[業者本部新売価] = TMP.[本部新売価]
,[業者店舗旧売価] = TMP.[店舗旧売価]
,[業者店舗新売価] = TMP.[店舗新売価]
,[業者店舗旧単価適用区分] = TMP.[店舗旧単価適用区分]
,[業者店舗新単価適用区分] = TMP.[店舗新単価適用区分]
,[業者単価単位] = TMP.[単価単位]
,[業者発注入数] = TMP.[発注入数]
,[業者発注単位] = TMP.[発注単位]
,[業者消費税区分] = TMP.[消費税区分]
,[業者発注区分] = TMP.[発注区分]
,[業者物流区分] = TMP.[物流区分]
,[業者相場品区分] = TMP.[相場品区分]
,[登録ﾕｰｻﾞID] = ISNULL(TMP.[登録ﾕｰｻﾞID], :logonUserId_1)
,[登録日付] = ISNULL(TMP.[登録日付], TMP.[企業反映日付])
,[修正ﾕｰｻﾞID] = CASE WHEN ([M_業者企業食材].[登録ﾕｰｻﾞID] IS NULL AND [M_業者企業食材].[修正日付] IS NULL)
                THEN NULL
                ELSE :logonUserId_2
                END
,[修正日付] = CASE WHEN ([M_業者企業食材].[登録日付] IS NULL AND [M_業者企業食材].[修正日付] IS NULL)
              THEN NULL
              ELSE [M_業者企業食材].[企業反映日付]
              END
,[業者取扱開始日] = TMP.[取扱開始日]
,[業者取扱終了日] = TMP.[取扱終了日]
,[業者小数発注] = TMP.[小数発注]
,[業者備考] = TMP.[備考]
,[業者新消費税区分開始日] = TMP.[新消費税区分開始日]
,[業者新消費税区分] = TMP.[新消費税区分]
,[最終更新ﾕｰｻﾞID] = :userId
,[最終更新日付] = :updateDateTime
,[最終更新利用者区分] = :userType
,[最終更新ｽﾃｰﾀｽ] = 10
 FROM
(SELECT
 [M_業者企業食材].*
,CASE WHEN [M_企業食材].[企業食材名称] IS NULL OR [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 0
 THEN [M_業者企業食材].[企業食材名称]
 ELSE [M_企業食材].[企業食材名称]
 END AS 更新_企業食材名称
,CASE WHEN [M_企業食材].[企業食材ｶﾅ名称] IS NULL OR [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 0
 THEN [M_業者企業食材].[企業食材ｶﾅ名称]
 ELSE [M_企業食材].[企業食材ｶﾅ名称]
 END AS 更新_企業食材ｶﾅ名称
,CASE WHEN [M_企業食材].[大分類CD] IS NULL OR [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 0
 THEN [M_業者企業食材].[大分類CD]
 ELSE [M_企業食材].[大分類CD]
 END AS 更新_大分類CD
,CASE WHEN [M_企業食材].[中分類CD] IS NULL OR [M_企業仕入先].[業者委任ﾌﾗｸﾞ] = 0
 THEN [M_業者企業食材].[中分類CD]
 ELSE [M_企業食材].[中分類CD]
 END AS 更新_中分類CD
 FROM [M_業者企業食材]
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
  ON [M_企業食材].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
 AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
 WHERE [M_業者企業食材].[食材ID] = :shokuzaiId
 AND [M_業者企業食材].[業者CD] = :shiiresakiCode
 AND [M_業者企業食材].[企業更新ﾌﾗｸﾞ] = 1
 AND ISNULL([M_業者企業食材].[業者食材CD], '') <> ''
 AND ISNULL([M_業者企業食材].[業者食材名称], '') <> ''
 AND ISNULL([M_業者企業食材].[業者食材ｶﾅ名称], '') <> ''
) AS TMP
 WHERE [M_業者企業食材].[食材ID] = TMP.[食材ID]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('logonUserId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserId_2', $aspitSession->logonUserId());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('userType', $aspitSession->logonUserType());
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        //SQL実行
        return $stmt->executeSql();
    }


    /**
     * [M_業者企業食材_単価]の業者項目更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $shokuzaiId     食材ID
     * @param int    $num            食材ID枝番
     * @return int 更新行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateGyoshaColumns_GyoshaKigyoShokuzaiTanka(string $updateDateTime, string $shokuzaiId, int $num): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者企業食材_単価] SET
 [業者取扱開始日] = [M_業者企業食材_単価].[取扱開始日]
,[業者取扱終了日] = [M_業者企業食材_単価].[取扱終了日]
,[業者本部旧売価] = [M_業者企業食材_単価].[本部旧売価]
,[業者店舗旧売価] = [M_業者企業食材_単価].[店舗旧売価]
,[業者店舗旧単価適用区分] = [M_業者企業食材_単価].[店舗旧単価適用区分]
,[業者新単価開始日] = [M_業者企業食材_単価].[新単価開始日]
,[業者本部新売価] = [M_業者企業食材_単価].[本部新売価]
,[業者店舗新売価] = [M_業者企業食材_単価].[店舗新売価]
,[業者店舗新単価適用区分] = [M_業者企業食材_単価].[店舗新単価適用区分]
,[業者発注入数] = [M_業者企業食材_単価].[発注入数]
,[業者発注単位] = [M_業者企業食材_単価].[発注単位]
,[業者備考] = [M_業者企業食材_単価].[備考]
,[最終更新ﾕｰｻﾞID] = :userId
,[最終更新日付] = :updateDateTime
,[最終更新利用者区分] = :userType
,[最終更新ｽﾃｰﾀｽ] = 10
 WHERE [M_業者企業食材_単価].[食材ID] = :shokuzaiId
 AND [M_業者企業食材_単価].[食材ID枝番] = :num
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('userType', $aspitSession->logonUserType());
        $stmt->bindIntValue('shokuzaiId', $shokuzaiId);
        $stmt->bindIntValue('num', $num);
        //SQL実行
        return $stmt->executeSql();
    }


    /**
     * [M_業者企業食材_承認履歴]の登録または更新を行うストアド [PM_業者企業食材_承認履歴_登録更新] の実行処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $shokuzaiId     食材ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePmGyoshaKigyoShokuzaiShoninHistoryUpdate(string $updateDateTime, string $shokuzaiId)
    {
        //[PM_業者企業食材_承認履歴_登録更新] 処理タイプ, 食材ID, プログラムID, ﾕｰｻﾞID, 更新日時
        $sql = 'EXECUTE :intError = [dbo].[PM_業者企業食材_承認履歴_登録更新] :intActionType, :numShokuzaiId, :varProgramId, :varUserId, :varUpdateDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('intActionType', 3); //3:業者の確認処理
        $stmt->bindIntValue('numShokuzaiId', $shokuzaiId);
        $stmt->bindStrValue('varProgramId', $this->programId);
        $stmt->bindStrValue('varUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('varUpdateDate', $updateDateTime);
        $stmt->getPDOStatement()->bindParam('intError', $intError);
        //ストアドプロシージャの実行
        $stmt->executeSql();
        //結果コード判定
        if ($intError != 0) {
            throw new AspitDatabaseException("PM_業者企業食材_承認履歴_登録更新:プロシージャ内部エラー：[$intError]");
        }
    }

    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    表示制御用の設定リスト
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList): string
    {
        $criteriaList = [];

        //・[L_ダウンロードログF].[ProgramId]登録用
        $programId = $requestData['downloadLogProgramId'];

        //・企業名
        $criteria = $requestData['kigyoName'];
        $criteriaList[] = ['name' => '企業名', 'value' => $criteria];

        //・大分類名
        $criteria = $requestData['daibunruiName'];
        $criteriaList[] = ['name' => '大分類名', 'value' => $criteria];

        if ($requestData['existChubunrui']) {
            //・中分類名
            $criteria = $requestData['chubunruiName'];
            $criteriaList[] = ['name' => '中分類名', 'value' => $criteria];
        }

        //・仕入先食材コード
        switch ($requestData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($requestData['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $count = count($shokuzaiCodeList);
                        $criteria = $shokuzaiCodeList[0];
                        if ($count > 1) {
                            $criteria .= ' 他' . ($count - 1) . '件';
                        }
                    } else {
                        $criteria = '指定無し';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                        $criteria .= $requestData['shokuzaiCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['shokuzaiCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => '仕入先食材コード', 'value' => $criteria];

        //・仕入先食材名称
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shokuzaiNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['shokuzaiName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shokuzaiNameList) {
            $criteria = implode(' ', $shokuzaiNameList);
            if ($requestData['shokuzaiNameCondition'] === '2') {
                $criteria .= '（いずれかを含む）';
            } else {
                $criteria .= '（全て含む）';
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '仕入先食材名称', 'value' => $criteria];

        //・配送パターン
        $criteria = $requestData['haisouPatternName'];
        $criteriaList[] = ['name' => '配送パターン', 'value' => $criteria];

        //・対象期間
        if ($requestData['dateBaseDateFrom']) {
            $criteria = $requestData['dateBaseDateFrom'];
            $criteria .= ' ～ ';
            if ($requestData['dateBaseDateTo']) {
                $criteria .= $requestData['dateBaseDateTo'];
            }
        } else {
            if ($requestData['dateBaseDateTo']) {
                $criteria = ' ～ ' . $requestData['dateBaseDateTo'];
            } else {
                $criteria = '指定無し';
            }
        }
        $criteriaList[] = ['name' => '対象期間', 'value' => $criteria];

        //・取扱食材
        switch ($requestData['usingShokuzai']) {
            case '1':
                $criteria = '取扱中';
                break;
            case '2':
                $criteria = '取扱終了';
                break;
            default:
                $criteria = '全て';
                break;
        }
        $criteriaList[] = ['name' => '取扱食材', 'value' => $criteria];


        //・食材絞込条件1
        $list = [];
        if ($requestData['isYetShoninShokuzai']) {
            $list[] = '企業にて未承認の食材を表示';
        }
        if ($requestData['isShoninShokuzai']) {
            $list[] = '企業にて承認済みの食材を表示';
        }
        if ($requestData['isRefusedShokuzai']) {
            $list[] = '企業にて却下の食材を表示';
        }
        if ($list) {
            $criteria = implode("、\n", $list);
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件1', 'value' => $criteria];

        //・食材絞込条件2
        if ($requestData['isYetConfirmedShokuzai']) {
            $criteria = '企業にて更新の食材で未確認の食材を表示';
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件2', 'value' => $criteria];

        //・食材絞込条件3
        if ($requestData['isUnmatchedShokuzai']) {
            $criteria = '単価アンマッチ食材の表示';
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件3', 'value' => $criteria];

        //・食材絞込条件4
        if ($requestData['isTankaZeroShokuzai']) {
            $criteria = '単価０円の食材を表示';
        } else {
            $criteria = 'なし';
        }
        $criteriaList[] = ['name' => '食材絞込条件4', 'value' => $criteria];

        //・添付ファイル
        switch ($requestData['attachFile']) {
            case 1:
                $criteria = 'ファイル有りのみ';
                break;
            case 2:
                $criteria = 'ファイル無しのみ';
                break;
            default:
                $criteria = '全て';
                break;
        }
        $criteriaList[] = ['name' => '添付ファイル', 'value' => $criteria];

        if ($settingList['不要食材削除フラグ']) {
            //・削除予定食材
            switch ($requestData['deleteExpectedFood']) {
                case ExistsFilter::NOT_EXISTS:
                    $criteria = '削除予定食材を対象としない';
                    break;
                case ExistsFilter::EXISTS:
                    $criteria = '削除予定食材のみを対象とする';
                    break;
                default:
                    $criteria = '全て';
                    break;
            }
            $criteriaList[] = ['name' => '削除予定食材', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }


    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }

    /**
     * L_アップロードログF_業者食材の更新処理
     *
     * @param string $targetFilePath 処理対象のファイルパス
     * @param string $targetFileName 処理対象ﾌｧｲﾙ名
     * @param int    $fileKbn        処理対象ﾌｧｲﾙ区分
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFilePath, string $targetFileName, int $fileKbn): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材 (
    実行日時
  , 実行ﾕｰｻﾞID
  , 仕入先CD
  , 処理ｽﾃｰﾀｽ
  , 処理対象ﾌｧｲﾙ名
  , ComType
  , 処理対象ﾌｧｲﾙﾊﾟｽ
  , ファイル区分
)
VALUES (
    :dateTime
  , :userId
  , :kigyoCode
  , 0
  , CONVERT(varchar(200), :targetFileName)
  , :comType
  , :targetFilePath
  , :fileKbn
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('comType', $this->getAspitSession()->logonUserType());
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        $stmt->bindIntValue('fileKbn', $fileKbn);
        //INSERT実行
        $stmt->executeSql();

        //挿入された最後のID値を返す(@@IDENTIFY)
        return $this->conn->lastInsertId();
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * @param string $shoriId 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }


    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }
    //endregion

    //region 履歴レイヤ用

    /**
     * [L_ダウンロードログF] の取得処理
     *
     * @param string $fcmode
     * @param int    $keepDays
     * @param bool   $isDisplayPerTenpoDownloadButton
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays, bool $isDisplayPerTenpoDownloadButton): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT TOP 50
 ログ.[処理ID]
,ログ.[作成日時]
,ログ.[ProgramId]
,ログ.[実行ﾕｰｻﾞID]
,ログ.[処理ｽﾃｰﾀｽ]
,ログ.[ﾌｧｲﾙ名]
,ログ.[保存先ファイルパス]
 FROM [L_ダウンロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ProgramId] <> 'tmf490_2'
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
 ORDER BY ログ.[作成日時] DESC
SQL;

        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        if ($isDisplayPerTenpoDownloadButton) {
            //店舗毎単価ダウンロードボタンが表示の場合、ProgramIdで絞り込みを行わない
            $sql = str_replace("AND ログ.[ProgramId] <> 'tmf490_2'", '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）
     *
     * @param string $fcmode
     * @param int    $keepDays
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
 FROM [L_ダウンロード検索条件F] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_ダウンロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_ダウンロード検索条件F].[処理ID]
 AND ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ProgramId] LIKE 'tmf490%'
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
)
 ORDER BY
 [処理ID] DESC
,[表示順]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //２次元配列取得用
        $list = $stmt->selectArrayData();

        //処理IDをキーとした３次元配列にする
        $resultList = [];
        foreach ($list as $item) {
            $resultList[$item['処理ID']][] = $item;
        }
        return $resultList;
    }

    /**
     * アップロード履歴の取得
     *
     * @param bool $isDisplayPerTenpoDownloadButton 店舗毎単価ダウンロードボタン表示有無
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(bool $isDisplayPerTenpoDownloadButton): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ﾕｰｻﾞID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[ｴﾗｰ件数]
,[処理対象ﾌｧｲﾙ名]
,[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
,[ｴﾗｰﾌｧｲﾙ名]
,[ファイル区分]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[仕入先CD] = :workComCode
 AND (ログ.[ComType] = :logonUserType OR ログ.[ComType] IS NULL)
 AND ログ.[ファイル区分] = 1
 ORDER BY ログ.[実行日時] DESC
SQL;
        $sql = str_replace('100', strval(Tmf490Controller::UPLOAD_HISTORY_LIMIT), $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND (ログ.[ComType] = :logonUserType OR ログ.[ComType] IS NULL)', '', $sql);
        }
        if ($isDisplayPerTenpoDownloadButton) {
            //店舗毎単価ダウンロードボタンが表示の場合、ファイル区分で絞り込みを行わない
            $sql = str_replace('AND ログ.[ファイル区分] = 1', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();

    }
//endregion


//region ファイルダウンロード

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理対象ﾌｧｲﾙ名]
,ログ.[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[仕入先CD] = :shiiresakiCode
 AND (ログ.[ComType] = :logonUserType OR ログ.[ComType] IS NULL)
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace(' and (ログ . [ComType] = :logonUserType or ログ . [ComType] IS NULL)', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['処理対象ﾌｧｲﾙ名'];
        $filePath = AspitPath::getPathOfFileServerUpload() . DS . trim($fileInfo['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名']);
        return [$fileName, $filePath];
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理対象ﾌｧｲﾙ名]
,ログ.[ｴﾗｰﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_業者食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[仕入先CD] = :shiiresakiCode
 AND (ログ.[ComType] = :logonUserType OR ログ.[ComType] IS NULL)
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace(' and (ログ . [ComType] = :logonUserType or ログ . [ComType] IS NULL)', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['処理対象ﾌｧｲﾙ名'];
        $filePath = AspitPath::getPathOfFileServerUpload() . DS . trim($fileInfo['ｴﾗｰﾌｧｲﾙ名']);
        return [$fileName, $filePath];
    }

//endregion

// region Tmf491 ＆ Tmf492

    /**
     * 表示項目設定の一連の登録処理
     *
     * @param array  $tableData 登録用のデータリスト
     * @param string $mode      表示項目/ download: ダウンロード出力項目/ perTenpoDl: 店舗毎単価ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTableData(array $tableData, string $mode)
    {
        //データ事前削除
        $this->deleteTableData($mode);
        //テーブルに設定情報を登録
        $this->insertTableData($tableData, $mode);
        //行番号を最適化
        $this->updateTableOptimizeSequence($mode);
        if ($mode !== 'download') {
            //表示固定区分を更新
            $this->updateTableFixed();
        }
    }

    /**
     * [M_業者食材一覧表示項目設定]のレコード削除処理。
     *
     * @param string $mode 表示項目/ download: ダウンロード出力項目/ perTenpoDl: 店舗毎単価ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTableData(string $mode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_業者食材一覧表示項目設定
 WHERE dbo.M_業者食材一覧表示項目設定.業者CD = :shiiresakiCode
   AND dbo.M_業者食材一覧表示項目設定.表示対象区分 = :target
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('target', ($mode === 'perTenpoDl') ? 3 : (($mode === 'download') ? 2 : 1));
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_業者食材一覧表示項目設定]への登録処理。
     *
     * @param array  $tableData 登録用のデータリスト
     * @param string $mode      表示項目/ download: ダウンロード出力項目/ perTenpoDl: 店舗毎単価ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTableData(array $tableData, string $mode)
    {
        $shiiresakiCode = $this->getAspitSession()->workComCode();
        $userId = $this->getAspitSession()->logonUserId();
        $updateDate = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_業者食材一覧表示項目設定 (
   業者CD
 , 項目ID
 , 表示順
 , 表示固定区分
 , 表示対象区分
 , 出力ﾌｫｰﾏｯﾄ
 , ﾕｰｻﾞID
 , 更新日付
)
VALUES (:shiiresakiCode, :colId, :seqValue, :fixed, :target, :format, :userId, :updateDate)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($tableData as $key => $value) {
            $suffix = str_pad((string)$key, 2, '0', STR_PAD_LEFT);
            $suffixList[$key] = $suffix;
            $sqlValueList[] = "(:shiiresakiCode_$suffix, :colId_$suffix, :seqValue_$suffix, :fixed_$suffix, :target_$suffix, :format_$suffix, :userId_$suffix, :updateDate_$suffix)";
        }
        $sql = str_replace('(:shiiresakiCode, :colId, :seqValue, :fixed, :target, :format, :userId, :updateDate)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //※パラメータ最大は2100個だが、175項目×8＝1400なのでOK
        foreach ($tableData as $key => $value) {
            $suffix = $suffixList[$key];
            $stmt->bindIntValue('shiiresakiCode_' . $suffix, $shiiresakiCode);
            $stmt->bindIntValue('colId_' . $suffix, $value['colId']);
            $stmt->bindIntValue('seqValue_' . $suffix, $value['seqValue']);
            $stmt->bindIntValue('fixed_' . $suffix, $value['fixed']);
            $stmt->bindIntValue('target_' . $suffix, ($mode === 'perTenpoDl') ? 3 : (($mode === 'download') ? 2 : 1));
            $stmt->bindIntValue('format_' . $suffix, $value['format']);
            $stmt->bindStrValue('userId_' . $suffix, $userId);
            $stmt->bindStrValue('updateDate_' . $suffix, $updateDate);
        }
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 行番号を最適化
     *
     * @param string $mode 表示項目/ download: ダウンロード出力項目/ perTenpoDl: 店舗毎単価ダウンロード出力項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTableOptimizeSequence(string $mode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_業者食材一覧表示項目設定 SET
 表示順 = TMP.表示順
FROM
 (SELECT
    業者CD
   ,項目ID
   ,表示対象区分
   ,ROW_NUMBER() OVER (ORDER BY 表示順,項目ID) AS 表示順
  FROM M_業者食材一覧表示項目設定
  WHERE 業者CD = :shiiresakiCode
   AND 表示対象区分 = :target
   AND [項目ID] > 0
 ) AS TMP
WHERE TMP.業者CD = M_業者食材一覧表示項目設定.業者CD
 AND TMP.項目ID = M_業者食材一覧表示項目設定.項目ID
 AND TMP.表示対象区分 = M_業者食材一覧表示項目設定.表示対象区分
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('target', ($mode === 'perTenpoDl') ? 3 : (($mode === 'download') ? 2 : 1));
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_企業食材一覧表示項目設定].[表示固定区分]の更新処理（表示項目設定用）。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTableFixed()
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_業者食材一覧表示項目設定] SET
 [表示固定区分] = 1
 FROM
(SELECT [業者CD],[表示順] FROM [M_業者食材一覧表示項目設定]
 WHERE [業者CD] = :shiiresakiCode
 AND [表示対象区分] = 1
 AND [表示固定区分] = 1
) AS TMP
 WHERE [M_業者食材一覧表示項目設定].[業者CD] = TMP.[業者CD]
 AND [M_業者食材一覧表示項目設定].[表示対象区分] = 1
 AND [M_業者食材一覧表示項目設定].[表示順] < TMP.[表示順]
 AND [M_業者食材一覧表示項目設定].[項目ID] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //SQL実行
        $stmt->executeSql();
    }

//endregion

}


