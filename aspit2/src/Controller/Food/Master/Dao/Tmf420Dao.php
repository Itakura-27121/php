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
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxChubunruiDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\Controller\Food\Master\Tmf420Controller;


/**
 * 「食材承認一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version  Rev 19.6.6   （help-4134）の関連：一般ユーザで管理者ユーザの承認ファイルをＤＬ可能だった問題に対応 by 吉村
 * @version  Rev 24.1.29  （help-10920）チェックをしていない商品が承認されてしまう対応 by 山下
 * @version  Rev 25.8.7 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */
class Tmf420Dao extends BaseAspitFoodDao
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
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 大分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistDaibunruiList(array $criteria): bool
    {
        $dao = new SelectboxDaibunruiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 中分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistChubunruiList(array $criteria): bool
    {
        $dao = new SelectboxChubunruiDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    /**
     * 承認ルート、チェック機能の使用有無の取得
     *
     * @param string $fcmode fcmode
     * @return array
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKigyoMasterSetting(string $fcmode): array
    {
        //SQL構築
        if ($fcmode !== FcMode::SVR) {
            $sql = <<<SQL
SELECT
   [食材承認ルート設定使用段階]
 , [食材承認確認機能_使用有無]
 , [食の安心情報ｻｰﾋﾞｽ使用区分]
 , [引上げ承認使用有無]
 , 0 AS SVRチェック機能使用有無
FROM [M_企業修正] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;
        } else {
            //SVRは食の安心画面利用できないので0で取得
            //※引上げ承認使用有無は元々使っていないが、一応取得
            $sql = <<<SQL
SELECT
   MAX([食材承認ルート設定使用段階]) AS 食材承認ルート設定使用段階
 , MAX([食材承認確認機能_使用有無]) AS 食材承認確認機能_使用有無
 , 0 AS [食の安心情報ｻｰﾋﾞｽ使用区分]
 , 0 AS [引上げ承認使用有無]
 , MIN([食材承認確認機能_使用有無]) AS SVRチェック機能使用有無
  FROM [M_SVR担当店舗] WITH(NOLOCK)
LEFT JOIN [M_企業修正] WITH(NOLOCK)
       ON [M_企業修正].[企業CD] = [M_SVR担当店舗].[企業CD]
 WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCode
   AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :userId
SQL;
        }
        try {
            $aspitSession = $this->getAspitSession();
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            if ($fcmode === FcMode::SVR) {
                $stmt->bindStrValue('userId', $aspitSession->logonUserId());
            }
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //region [WM_食材承認一覧] の操作関連

    /**
     * [WM_食材承認一覧]ワークテーブル登録処理。
     *
     * @param string $createDateTime     [WM_食材承認一覧].[作成日時]
     * @param array  $criteria           検索条件（画面からのリクエストデータ）
     * @param bool   $isCheckMode        チェック起動
     * @param array  $kigyoMasterSetting M_企業修正
     * @param string $fcmode             fcmode
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableShoninList(string $createDateTime, array $criteria, bool $isCheckMode, array $kigyoMasterSetting, string $fcmode): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkTable($createDateTime, $criteria);
        //モードチェックの更新 SVRの場合のみ
        if ($criteria['fcmode'] === FcMode::SVR) {
            $this->updateWorkTableModeCheck($createDateTime);
        }

        if (!$isCheckMode) {
            //引き上げ承認の設定
            $this->logger->debug('Tmf420Controller->loadMeisai：[WM_食材承認一覧]ワークデータ更新：引上げ承認対象ﾌﾗｸﾞ');
            $this->updateOverwriteShoninFlag($createDateTime, $fcmode);
        }

        //承認権限ありﾌﾗｸﾞの設定
        $this->logger->debug('Tmf420Controller->loadMeisai：[WM_食材承認一覧]ワークデータ更新：承認権限ありﾌﾗｸﾞ');
        $this->updateShoninAuthorityFlag($createDateTime, $isCheckMode, $kigyoMasterSetting, $fcmode);

        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_食材承認一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.WM_食材承認一覧
 WHERE dbo.WM_食材承認一覧.AspitID = :aspitID
   AND dbo.WM_食材承認一覧.作成日時 = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * ワークテーブル登録
     *
     * @param string $createDateTime [WM_食材承認一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable(string $createDateTime, array $criteria): int
    {
        $param = [];
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_食材承認一覧]
(
     [作成日時]
    ,[AspitID]
    ,[ステータス]
    ,[登録日付]
    ,[修正日付]
    ,[企業反映日付]
    ,[確認日付]
    ,[仕入先略称]
    ,[企業CD]
    ,[企業食材CD]
    ,[企業食材名称_企業]
    ,[企業食材名称_仕入先]
    ,[企業食材ｶﾅ名称_仕入先]
    ,[規格]
    ,[仕入先新単価開始日]
    ,[仕入先本部旧売価]
    ,[仕入先店舗旧売価]
    ,[仕入先本部新売価]
    ,[仕入先店舗新売価]
    ,[新単価開始日]
    ,[本部旧売価]
    ,[店舗旧売価]
    ,[本部新売価]
    ,[店舗新売価]
    ,[仕入先CD]
    ,[仕入先食材CD]
    ,[食材ID]
    ,[取扱開始日]
    ,[取扱終了日]
    ,[大分類CD_仕入先]
    ,[大分類名称_仕入先]
    ,[中分類CD_仕入先]
    ,[中分類名称_仕入先]
    ,[大分類CD_企業]
    ,[大分類名称_企業]
    ,[中分類CD_企業]
    ,[中分類名称_企業]
    ,[相場品区分]
    ,[仕入先相場品区分]
    ,[諸口区分]
    ,[相場品使用区分]
    ,[単価単位]
    ,[単位名称]
    ,[仕入先単価単位]
    ,[仕入先単位名称]
    ,[企業更新ﾌﾗｸﾞ]
    ,[仕入先委任ﾌﾗｸﾞ]
    ,[モードチェック]
    ,[企業CD_地区食材]
    ,[企業CD_店舗食材]
    ,[仕入先店舗旧単価適用区分]
    ,[仕入先店舗新単価適用区分]
    ,[店舗旧単価適用区分]
    ,[店舗新単価適用区分]
    ,[仕入先取扱開始日]
    ,[仕入先取扱終了日]
    ,[仕入先本部旧売価_2価目]
    ,[仕入先本部新売価_2価目]
    ,[仕入先店舗旧売価_2価目]
    ,[仕入先店舗新売価_2価目]
    ,[仕入先店舗旧単価適用区分_2価目]
    ,[仕入先店舗新単価適用区分_2価目]
    ,[仕入先本部旧売価_3価目]
    ,[仕入先本部新売価_3価目]
    ,[仕入先店舗旧売価_3価目]
    ,[仕入先店舗新売価_3価目]
    ,[仕入先店舗旧単価適用区分_3価目]
    ,[仕入先店舗新単価適用区分_3価目]
    ,[本部旧売価_2価目]
    ,[本部新売価_2価目]
    ,[店舗旧売価_2価目]
    ,[店舗新売価_2価目]
    ,[店舗旧単価適用区分_2価目]
    ,[店舗新単価適用区分_2価目]
    ,[本部旧売価_3価目]
    ,[本部新売価_3価目]
    ,[店舗旧売価_3価目]
    ,[店舗新売価_3価目]
    ,[店舗旧単価適用区分_3価目]
    ,[店舗新単価適用区分_3価目]
    ,[仕入先企業食材_単価_2価目有無]
    ,[仕入先企業食材_単価_3価目有無]
    ,[承認2重化使用ﾌﾗｸﾞ]
    ,[自動付番区分]
    ,[企業食材CD桁数区分]
    ,[企業食材CD桁数]
    ,[企業食材CD頭文字区分]
    ,[企業食材CD頭文字]
    ,[使用コード範囲区分]
    ,[使用コード範囲開始]
    ,[使用コード範囲終了]
    ,[食材中分類必須区分]
    ,[処理対象ﾌﾗｸﾞ]
    ,[入力企業食材CD]
    ,[選択大分類CD]
    ,[選択中分類CD]
    ,[処理中ﾌﾗｸﾞ]
    ,[行番号]
    ,[食材承認ﾙｰﾄCD]
    ,[食材承認ﾙｰﾄ名]
    ,[引上げ承認対象ﾌﾗｸﾞ]
    ,[承認権限ありﾌﾗｸﾞ]
    ,[発注単位]
    ,[発注単位名称]
    ,[発注入数]
    ,[発注単位_2価目]
    ,[発注単位名称_2価目]
    ,[発注入数_2価目]
    ,[発注単位_3価目]
    ,[発注単位名称_3価目]
    ,[発注入数_3価目]
    ,[仕入先発注単位]
    ,[仕入先発注単位名称]
    ,[仕入先発注入数]
    ,[仕入先単価単位_2価目]
    ,[仕入先単価単位名称_2価目]
    ,[仕入先発注単位_2価目]
    ,[仕入先発注単位名称_2価目]
    ,[仕入先発注入数_2価目]
    ,[仕入先単価単位_3価目]
    ,[仕入先単価単位名称_3価目]
    ,[仕入先発注単位_3価目]
    ,[仕入先発注単位名称_3価目]
    ,[仕入先発注入数_3価目]
    ,[FDB業者コード]
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
    ,[ITFコード]
    ,[FDBFLG]
    ,[登録フラグ]
    ,[品質非公開フラグ設定]
    ,[価格非公開フラグ設定]
    ,[FDBチェック済フラグ]
    ,[前回食材承認ﾙｰﾄCD]
    ,[企業略称]
)
SELECT
     :createDateTime
    ,:aspitID
    ,[WK_仕入先ﾃﾞｰﾀ取得].[ステータス]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[登録日付]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[修正日付]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[企業反映日付]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[確認日付]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先略称]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
    ,CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6
     THEN IsNull([TMP_M_業者企業食材_1次承認].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD])
     ELSE IsNull([M_企業食材].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD])
     END AS [企業食材CD]
    ,CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6
     THEN [TMP_M_業者企業食材_1次承認].[企業食材名称]
     ELSE [M_企業食材].[企業食材名称]
     END AS [企業食材名称_企業]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[企業食材名称] AS [企業食材名称_仕入先]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[企業食材ｶﾅ名称] AS [企業食材ｶﾅ名称_仕入先]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[規格]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者新単価開始日] AS [仕入先新単価開始日]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者本部旧売価] AS [仕入先本部旧売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧売価] AS [仕入先店舗旧売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者本部新売価] AS [仕入先本部新売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新売価] AS [仕入先店舗新売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[新単価開始日]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[本部旧売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗旧売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[本部新売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗新売価]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者CD] AS [仕入先CD]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD] AS [仕入先食材CD]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[食材ID]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[取扱開始日]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[取扱終了日]
    ,CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6
     THEN [TMP_M_業者企業食材_1次承認].[大分類CD]
     ELSE [WK_仕入先ﾃﾞｰﾀ取得].[大分類CD]
     END AS [大分類CD_仕入先]
    ,[業者大分類].[大分類名称] AS [大分類名称_仕入先]
    ,CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6
     THEN [TMP_M_業者企業食材_1次承認].[中分類CD]
     ELSE [WK_仕入先ﾃﾞｰﾀ取得].[中分類CD]
     END AS [中分類CD_仕入先]
    ,[業者中分類].[中分類名称] AS [中分類名称_仕入先]
    ,CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6
     THEN [TMP_M_業者企業食材_1次承認].[大分類CD]
     ELSE [M_企業食材].[大分類CD]
     END AS [大分類CD_企業]
    ,[企業大分類].[大分類名称] AS [大分類名称_企業]
    ,CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6
     THEN [TMP_M_業者企業食材_1次承認].[中分類CD]
     ELSE [M_企業食材].[中分類CD]
     END AS [中分類CD_企業]
    ,[企業中分類].[中分類名称] AS [中分類名称_企業]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[相場品区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者相場品区分] AS [仕入先相場品区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[諸口区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[相場品使用区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[単価単位]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[単位名称]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者単価単位] AS [仕入先単価単位]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者単位名称] AS [仕入先単位名称]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[企業更新ﾌﾗｸﾞ]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者委任ﾌﾗｸﾞ]
    ,0 AS [モードチェック]
    ,0 AS [企業CD_地区食材]
    ,0 AS [企業CD_店舗食材]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧単価適用区分] AS [仕入先店舗旧単価適用区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新単価適用区分] AS [仕入先店舗新単価適用区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗旧単価適用区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗新単価適用区分]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者取扱開始日] AS [仕入先取扱開始日]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者取扱終了日] AS [仕入先取扱終了日]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者本部旧売価_2価目] AS [仕入先本部旧売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者本部新売価_2価目] AS [仕入先本部新売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧売価_2価目] AS [仕入先店舗旧売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新売価_2価目] AS [仕入先店舗新売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧単価適用区分_2価目] AS [仕入先店舗旧単価適用区分_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新単価適用区分_2価目] AS [仕入先店舗新単価適用区分_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者本部旧売価_3価目] AS [仕入先本部旧売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者本部新売価_3価目] AS [仕入先本部新売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧売価_3価目] AS [仕入先店舗旧売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新売価_3価目] AS [仕入先店舗新売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧単価適用区分_3価目] AS [仕入先店舗旧単価適用区分_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新単価適用区分_3価目] AS [仕入先店舗新単価適用区分_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[本部旧売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[本部新売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗旧売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗新売価_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗旧単価適用区分_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗新単価適用区分_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[本部旧売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[本部新売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗旧売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗新売価_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗旧単価適用区分_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[店舗新単価適用区分_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者企業食材_単価_2価目有無] AS [仕入先企業食材_単価_2価目有無]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者企業食材_単価_3価目有無] AS [仕入先企業食材_単価_3価目有無]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[承認２重化使用ﾌﾗｸﾞ]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[自動付番区分], 1) ELSE ISNULL(食材登録ルール_企業設定.[自動付番区分], 1) END AS [自動付番区分]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[企業食材CD桁数区分], 1) ELSE ISNULL(食材登録ルール_企業設定.[企業食材CD桁数区分], 1) END AS [企業食材CD桁数区分]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[企業食材CD桁数], 13) ELSE ISNULL(食材登録ルール_企業設定.[企業食材CD桁数], 13) END AS [企業食材CD桁数]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[企業食材CD頭文字区分], 1) ELSE ISNULL(食材登録ルール_企業設定.[企業食材CD頭文字区分], 1) END AS [企業食材CD頭文字区分]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[企業食材CD頭文字], '') ELSE ISNULL(食材登録ルール_企業設定.[企業食材CD頭文字], '') END AS [企業食材CD頭文字]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[使用コード範囲区分], 1) ELSE ISNULL(食材登録ルール_企業設定.[使用コード範囲区分], 1) END AS [使用コード範囲区分]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[使用コード範囲開始], '') ELSE ISNULL(食材登録ルール_企業設定.[使用コード範囲開始], '') END AS [使用コード範囲開始]
    ,CASE WHEN 食材登録ルール_企業仕入先.[仕入先CD] > 0 THEN ISNULL(食材登録ルール_企業仕入先.[使用コード範囲終了], '') ELSE ISNULL(食材登録ルール_企業設定.[使用コード範囲終了], '') END AS [使用コード範囲終了]
    ,ISNULL(食材登録ルール_企業設定.[食材中分類必須区分], 0) AS [食材中分類必須区分]
    ,0 AS [処理対象ﾌﾗｸﾞ]
    ,'' AS [入力企業食材CD]
    ,0 AS [選択大分類CD]
    ,0 AS [選択中分類CD]
    ,CASE WHEN [M_処理].[食材ID] IS NULL THEN 0 ELSE 1 END AS [処理中ﾌﾗｸﾞ]
    ,99999 AS 行番号
    ,[WK_仕入先ﾃﾞｰﾀ取得].[食材承認ﾙｰﾄCD]
    ,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
    ,0 AS 引上げ承認対象ﾌﾗｸﾞ
    ,0 AS 承認権限ありﾌﾗｸﾞ
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注単位]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注単位名称]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注入数]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注単位_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注単位名称_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注入数_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注単位_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注単位名称_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[発注入数_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者発注単位] AS [仕入先発注単位]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注単位名称]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[業者発注入数] AS [仕入先発注入数]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先単価単位_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先単価単位名称_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注単位_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注単位名称_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注入数_2価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先単価単位_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先単価単位名称_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注単位_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注単位名称_3価目]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[仕入先発注入数_3価目]
    ,NULL AS [FDB業者コード]
    ,NULL AS [メーカーコード]
    ,NULL AS [メーカープライベートコード]
    ,NULL AS [共通商品コード]
    ,NULL AS [ITFコード]
    ,NULL AS [FDBFLG]
    ,NULL AS [登録フラグ]
    ,NULL AS [品質非公開フラグ設定]
    ,NULL AS [価格非公開フラグ設定]
    ,0 AS [FDBチェック済フラグ]
    ,[WK_仕入先ﾃﾞｰﾀ取得].[前回食材承認ﾙｰﾄCD]
    ,[M_企業].[企業略称]
 FROM
 (SELECT
     CASE WHEN [承認履歴].[ステータス] IS NULL
     THEN
        (CASE WHEN [M_業者企業食材].[企業反映日付] IS NULL
         THEN 0
         ELSE
            (CASE WHEN ISNULL([M_業者企業食材].修正日付,[M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
             THEN 1
             ELSE
                (CASE WHEN [M_業者企業食材].[確認日付] IS NOT NULL AND  [M_業者企業食材].[確認日付] > [M_業者企業食材].[企業反映日付]
                 THEN 3
                 ELSE 2
                 END
                )
             END
            )
         END
        )
     ELSE [承認履歴].[ステータス]
     END AS [ステータス]
    ,[M_業者企業食材].[登録日付] AS 登録日付
    ,[M_業者企業食材].[修正日付] AS 修正日付
    ,[M_業者企業食材].[確認日付] AS 確認日付
    ,[M_業者企業食材].[企業反映日付] AS 企業反映日付
    ,[M_企業仕入先].[仕入先略称]
    ,[M_業者企業食材].[企業食材CD]
    ,[M_業者企業食材].[企業食材名称]
    ,[M_業者企業食材].[企業食材ｶﾅ名称]
    ,[M_業者企業食材].[業者食材名称]
    ,[M_業者企業食材].[業者食材ｶﾅ名称]
    ,[M_業者企業食材].[規格]
    ,[M_業者企業食材].[業者新単価開始日]
    ,[M_業者企業食材].[業者本部旧売価]
    ,[M_業者企業食材].[業者本部新売価]
    ,[M_業者企業食材].[業者店舗旧売価]
    ,[M_業者企業食材].[業者店舗新売価]
    ,[M_業者企業食材].[新単価開始日]
    ,[M_業者企業食材].[本部旧売価]
    ,[M_業者企業食材].[本部新売価]
    ,[M_業者企業食材].[店舗旧売価]
    ,[M_業者企業食材].[店舗新売価]
    ,[M_業者企業食材].[業者CD]
    ,[M_業者企業食材].[業者食材CD]
    ,[M_業者企業食材].[企業CD]
    ,[M_業者企業食材].[食材ID]
    ,[M_業者企業食材].[取扱開始日]
    ,[M_業者企業食材].[取扱終了日]
    ,[M_業者企業食材].[大分類CD]
    ,[M_業者企業食材].[中分類CD]
    ,[M_業者企業食材].[相場品区分]
    ,[M_業者企業食材].[業者相場品区分]
    ,[M_業者企業食材].[諸口区分]
    ,[M_企業仕入先].[相場品使用区分]
    ,[業者単位].[単位名称] AS [業者単位名称]
    ,[企業単位].[単位名称]
    ,[M_業者企業食材].[業者単価単位]
    ,[M_業者企業食材].[単価単位]
    ,[M_業者企業食材].[企業更新ﾌﾗｸﾞ]
    ,[M_企業仕入先].[業者委任ﾌﾗｸﾞ]
    ,[M_業者企業食材].[業者店舗旧単価適用区分]
    ,[M_業者企業食材].[業者店舗新単価適用区分]
    ,[M_業者企業食材].[店舗旧単価適用区分]
    ,[M_業者企業食材].[店舗新単価適用区分]
    ,[M_業者企業食材].[業者取扱開始日]
    ,[M_業者企業食材].[業者取扱終了日]
    ,[M_業者企業食材].[前回食材承認ﾙｰﾄCD]
    ,[M_業者企業食材_単価_2価目].[業者本部旧売価] AS [業者本部旧売価_2価目]
    ,[M_業者企業食材_単価_2価目].[業者本部新売価] AS [業者本部新売価_2価目]
    ,[M_業者企業食材_単価_2価目].[業者店舗旧売価] AS [業者店舗旧売価_2価目]
    ,[M_業者企業食材_単価_2価目].[業者店舗新売価] AS [業者店舗新売価_2価目]
    ,[M_業者企業食材_単価_2価目].[業者店舗旧単価適用区分] AS [業者店舗旧単価適用区分_2価目]
    ,[M_業者企業食材_単価_2価目].[業者店舗新単価適用区分] AS [業者店舗新単価適用区分_2価目]
    ,[M_業者企業食材_単価_3価目].[業者本部旧売価] AS [業者本部旧売価_3価目]
    ,[M_業者企業食材_単価_3価目].[業者本部新売価] AS [業者本部新売価_3価目]
    ,[M_業者企業食材_単価_3価目].[業者店舗旧売価] AS [業者店舗旧売価_3価目]
    ,[M_業者企業食材_単価_3価目].[業者店舗新売価] AS [業者店舗新売価_3価目]
    ,[M_業者企業食材_単価_3価目].[業者店舗旧単価適用区分] AS [業者店舗旧単価適用区分_3価目]
    ,[M_業者企業食材_単価_3価目].[業者店舗新単価適用区分] AS [業者店舗新単価適用区分_3価目]
    ,[M_業者企業食材_単価_2価目].[本部旧売価] AS [本部旧売価_2価目]
    ,[M_業者企業食材_単価_2価目].[本部新売価] AS [本部新売価_2価目]
    ,[M_業者企業食材_単価_2価目].[店舗旧売価] AS [店舗旧売価_2価目]
    ,[M_業者企業食材_単価_2価目].[店舗新売価] AS [店舗新売価_2価目]
    ,[M_業者企業食材_単価_2価目].[店舗旧単価適用区分] AS [店舗旧単価適用区分_2価目]
    ,[M_業者企業食材_単価_2価目].[店舗新単価適用区分] AS [店舗新単価適用区分_2価目]
    ,[M_業者企業食材_単価_3価目].[本部旧売価] AS [本部旧売価_3価目]
    ,[M_業者企業食材_単価_3価目].[本部新売価] AS [本部新売価_3価目]
    ,[M_業者企業食材_単価_3価目].[店舗旧売価] AS [店舗旧売価_3価目]
    ,[M_業者企業食材_単価_3価目].[店舗新売価] AS [店舗新売価_3価目]
    ,[M_業者企業食材_単価_3価目].[店舗旧単価適用区分] AS [店舗旧単価適用区分_3価目]
    ,[M_業者企業食材_単価_3価目].[店舗新単価適用区分] AS [店舗新単価適用区分_3価目]
    ,CASE WHEN [M_業者企業食材_単価_2価目].[食材ID] IS NULL THEN 0 ELSE 1 END AS [業者企業食材_単価_2価目有無]
    ,CASE WHEN [M_業者企業食材_単価_3価目].[食材ID] IS NULL THEN 0 ELSE 1 END AS [業者企業食材_単価_3価目有無]
    ,[M_企業仕入先].[承認２重化使用ﾌﾗｸﾞ]
    ,[M_業者企業食材].[消費税区分]
    ,[M_業者企業食材].[発注区分]
    ,[M_業者企業食材].[物流区分]
    ,[M_業者企業食材].[新二次店開始日]
    ,[M_業者企業食材].[二次店仕入先CD]
    ,[M_業者企業食材].[小数発注]
    ,[M_業者企業食材].[備考]
    ,[M_業者企業食材].[業者消費税区分]
    ,[M_業者企業食材].[業者発注区分]
    ,[M_業者企業食材].[業者物流区分]
    ,[M_業者企業食材].[業者新二次店開始日]
    ,[M_業者企業食材].[業者二次店仕入先CD]
    ,[M_業者企業食材].[業者小数発注]
    ,[M_業者企業食材].[業者備考]
    ,[M_業者企業食材].[食材承認ﾙｰﾄCD]
    ,[M_業者企業食材].[発注単位]
    ,[企業発注単位].[単位名称] AS [発注単位名称]
    ,[M_業者企業食材].[発注入数]
    ,[M_業者企業食材_単価_2価目].[発注単位] AS [発注単位_2価目]
    ,[発注単位_2価目].[単位名称] AS [発注単位名称_2価目]
    ,[M_業者企業食材_単価_2価目].[発注入数] AS [発注入数_2価目]
    ,[M_業者企業食材_単価_3価目].[発注単位] AS [発注単位_3価目]
    ,[発注単位_3価目].[単位名称] AS [発注単位名称_3価目]
    ,[M_業者企業食材_単価_2価目].[発注入数] AS [発注入数_3価目]
    ,[M_業者企業食材].[業者発注単位]
    ,[仕入先発注単位].[単位名称] AS [仕入先発注単位名称]
    ,[M_業者企業食材].[業者発注入数]
    ,[M_業者企業食材].[業者単価単位] AS [仕入先単価単位_2価目]
    ,[業者単位].[単位名称] AS [仕入先単価単位名称_2価目]
    ,[M_業者企業食材_単価_2価目].[業者発注単位] AS [仕入先発注単位_2価目]
    ,[仕入先発注単位_2価目].[単位名称] AS [仕入先発注単位名称_2価目]
    ,[M_業者企業食材_単価_2価目].[業者発注入数] AS [仕入先発注入数_2価目]
    ,[M_業者企業食材].[業者単価単位] AS [仕入先単価単位_3価目]
    ,[業者単位].[単位名称] AS [仕入先単価単位名称_3価目]
    ,[M_業者企業食材_単価_3価目].[業者発注単位] AS [仕入先発注単位_3価目]
    ,[仕入先発注単位_3価目].[単位名称] AS [仕入先発注単位名称_3価目]
    ,[M_業者企業食材_単価_2価目].[発注入数] AS [仕入先発注入数_3価目]
    FROM [M_業者企業食材] WITH(NOLOCK)
    LEFT JOIN
    (SELECT * FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
      WHERE NOT EXISTS
        (SELECT * FROM [M_業者企業食材_承認履歴] AS TMP WITH(NOLOCK)
          WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
            AND TMP.[更新日時] > [M_業者企業食材_承認履歴].[更新日時]
        )
    ) AS [承認履歴]
      ON [承認履歴].[食材ID] = [M_業者企業食材].[食材ID]
   INNER JOIN [M_企業仕入先] WITH(NOLOCK)
      ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
     AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
    LEFT JOIN [M_単位]
      AS [業者単位] WITH(NOLOCK)
      ON [業者単位].[単位CD] = [M_業者企業食材].[業者単価単位]
    LEFT JOIN [M_単位]
      AS [企業単位] WITH(NOLOCK)
      ON [企業単位].[単位CD] = [M_業者企業食材].[単価単位]
    LEFT JOIN [M_単位]
      AS [仕入先発注単位] WITH(NOLOCK)
      ON [仕入先発注単位].[単位CD] = [M_業者企業食材].[業者発注単位]
    LEFT JOIN [M_単位]
      AS [企業発注単位] WITH(NOLOCK)
      ON [企業発注単位].[単位CD] = [M_業者企業食材].[発注単位]
    LEFT JOIN [M_業者企業食材_単価]
      AS [M_業者企業食材_単価_2価目] WITH(NOLOCK)
      ON [M_業者企業食材_単価_2価目].[食材ID] = [M_業者企業食材].[食材ID]
     AND [M_業者企業食材_単価_2価目].[食材ID枝番] = 2
    LEFT JOIN [M_業者企業食材_単価]
      AS [M_業者企業食材_単価_3価目] WITH(NOLOCK)
      ON [M_業者企業食材_単価_3価目].[食材ID] = [M_業者企業食材].[食材ID]
     AND [M_業者企業食材_単価_3価目].[食材ID枝番] = 3
    LEFT JOIN [M_単位]
      AS [発注単位_2価目] WITH(NOLOCK)
      ON [発注単位_2価目].[単位CD] = [M_業者企業食材_単価_2価目].[発注単位]
    LEFT JOIN [M_単位]
      AS [仕入先発注単位_2価目] WITH(NOLOCK)
      ON [仕入先発注単位_2価目].[単位CD] = [M_業者企業食材_単価_2価目].[業者発注単位]
    LEFT JOIN [M_単位]
      AS [発注単位_3価目] WITH(NOLOCK)
      ON [発注単位_3価目].[単位CD] = [M_業者企業食材_単価_3価目].[発注単位]
    LEFT JOIN [M_単位]
      AS [仕入先発注単位_3価目] WITH(NOLOCK)
      ON [仕入先発注単位_3価目].[単位CD] = [M_業者企業食材_単価_3価目].[業者発注単位]
 ) AS [WK_仕入先ﾃﾞｰﾀ取得]
 LEFT JOIN [TMP_M_業者企業食材_1次承認] WITH(NOLOCK)
   ON [TMP_M_業者企業食材_1次承認].[業者CD] = [WK_仕入先ﾃﾞｰﾀ取得].[業者CD]
  AND [TMP_M_業者企業食材_1次承認].[業者食材CD] = [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD]
  AND [TMP_M_業者企業食材_1次承認].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 新規食材 ON 1 = 1 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 地区食材 ON 1 = 1 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 店舗食材 ON 1 = 1
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
   ON [M_企業食材].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
  AND [M_企業食材].[企業食材CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD]
 LEFT JOIN [M_大分類]
   AS [業者大分類] WITH(NOLOCK)
   ON [業者大分類].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
  AND [業者大分類].[大分類CD] = CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6 THEN [TMP_M_業者企業食材_1次承認].[大分類CD] ELSE [WK_仕入先ﾃﾞｰﾀ取得].[大分類CD] END
 LEFT JOIN [M_中分類]
   AS [業者中分類] WITH(NOLOCK)
   ON [業者中分類].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
  AND [業者中分類].[大分類CD] = CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6 THEN [TMP_M_業者企業食材_1次承認].[大分類CD] ELSE [WK_仕入先ﾃﾞｰﾀ取得].[大分類CD] END
  AND [業者中分類].[中分類CD] = CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6 THEN [TMP_M_業者企業食材_1次承認].[中分類CD] ELSE [WK_仕入先ﾃﾞｰﾀ取得].[中分類CD] END
 LEFT JOIN [M_大分類]
   AS [企業大分類] WITH(NOLOCK)
   ON [企業大分類].[企業CD] = [M_企業食材].[企業CD]
  AND [企業大分類].[大分類CD] = CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6 THEN [TMP_M_業者企業食材_1次承認].[大分類CD] ELSE [M_企業食材].[大分類CD] END
 LEFT JOIN [M_中分類]
   AS [企業中分類] WITH(NOLOCK)
   ON [企業中分類].[企業CD] = [M_企業食材].[企業CD]
  AND [企業中分類].[大分類CD] = CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6 THEN [TMP_M_業者企業食材_1次承認].[大分類CD] ELSE [M_企業食材].[大分類CD] END
  AND [企業中分類].[中分類CD] = CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 4 OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = 6 THEN [TMP_M_業者企業食材_1次承認].[中分類CD] ELSE [M_企業食材].[中分類CD] END
 LEFT JOIN [M_食材登録ﾙｰﾙ]
   AS 食材登録ルール_企業設定
   ON 食材登録ルール_企業設定.[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
  AND 食材登録ルール_企業設定.[仕入先CD] = 0
 LEFT JOIN [M_食材登録ﾙｰﾙ]
   AS 食材登録ルール_企業仕入先
   ON 食材登録ルール_企業仕入先.[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
  AND 食材登録ルール_企業仕入先.[仕入先CD] = [WK_仕入先ﾃﾞｰﾀ取得].[業者CD]
 LEFT JOIN [M_業者企業食材_承認履歴]
   AS [M_履歴] WITH(NOLOCK)
   ON [M_履歴].[食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID]
  AND [M_履歴].[ステータス] IN (8,9)
  AND [M_履歴].[ID] =
      (SELECT MAX(ID) AS MAX_ID
         FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
        WHERE [M_業者企業食材_承認履歴].[食材ID] = [M_履歴].[食材ID]
      )
 LEFT JOIN [M_業者企業食材_処理中]
   AS [M_処理] WITH(NOLOCK)
   ON [M_処理].[食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID]
 LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)
   ON [M_食材承認ルート].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
  AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [WK_仕入先ﾃﾞｰﾀ取得].[食材承認ﾙｰﾄCD]
 LEFT JOIN [M_企業] WITH(NOLOCK )
   ON [M_企業].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
 WHERE IsNULL([WK_仕入先ﾃﾞｰﾀ取得].[業者食材名称], '') <> ''
   AND IsNULL([WK_仕入先ﾃﾞｰﾀ取得].[業者食材ｶﾅ名称], '') <> ''
   AND IsNULL([WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD], '') <> ''

SQL;
        if ($criteria['fcmode'] === FcMode::SVR) {
            //SVRの場合は、モードチェックは後で更新
            //企業CD_地区食材
            $search = '0 AS [企業CD_地区食材]';
            $replace = <<<PARTS
(SELECT [M_食材地区単価].[企業CD]
   FROM [M_食材地区単価] WITH(NOLOCK)
  WHERE [M_食材地区単価].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
    AND ([M_食材地区単価].[旧食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID] OR [M_食材地区単価].[新食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID])
 )
PARTS;
            $sql = str_replace($search, $replace, $sql);
            //企業CD_店舗食材
            $search = '0 AS [企業CD_店舗食材]';
            $replace = <<<PARTS
(SELECT [M_食材店舗単価].[企業CD]
   FROM [M_食材店舗単価] WITH(NOLOCK)
  WHERE [M_食材店舗単価].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
    AND ([M_食材店舗単価].[旧食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID] OR [M_食材店舗単価].[新食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID])
 )
PARTS;
            $sql = str_replace($search, $replace, $sql);
            //SVRの場合、M_企業食材,M_食材地区単価,M_食材店舗単価のJOIN廃止
            $search = 'LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 新規食材 ON 1 = 1 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 地区食材 ON 1 = 1 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 店舗食材 ON 1 = 1';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        } else {
            //モードチェック
            $search = '0 AS [モードチェック]';
            $replace = 'CASE WHEN [新規食材].[企業食材CD] IS NULL';
            $replace .= ' THEN';
            $replace .= ' CASE WHEN [地区食材].[企業食材CD] IS NULL';
            $replace .= ' THEN [店舗食材].[企業食材CD]';
            $replace .= ' ELSE [地区食材].[企業食材CD]';
            $replace .= ' END';
            $replace .= ' ELSE [新規食材].[企業食材CD]';
            $replace .= ' END AS [モードチェック]';
            //企業CD_地区食材
            $sql = str_replace($search, $replace, $sql);
            $search = '0 AS [企業CD_地区食材]';
            $replace = '[地区食材].[企業CD] AS [企業CD_地区食材]';
            $sql = str_replace($search, $replace, $sql);
            //企業CD_店舗食材
            $search = '0 AS [企業CD_店舗食材]';
            $replace = '[店舗食材].[企業CD] AS [企業CD_店舗食材]';
            $sql = str_replace($search, $replace, $sql);
            //M_企業食材,M_食材地区単価,M_食材店舗単価のJOIN
            $search = 'LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 新規食材 ON 1 = 1 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 地区食材 ON 1 = 1 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 企業食材CD,0 AS 食材ID) AS 店舗食材 ON 1 = 1';
            $replace = <<<PARTS
LEFT JOIN
 (SELECT
    [企業CD]
   ,[企業食材CD]
   ,[旧食材ID] AS [食材ID]
   FROM [M_企業食材] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCD_02
 UNION
  SELECT
    [企業CD]
   ,[企業食材CD]
   ,[新食材ID] AS [食材ID]
   FROM [M_企業食材] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCD_03
 ) AS [新規食材]
   ON [新規食材].[食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID]
 LEFT JOIN
 (SELECT
    [企業CD]
   ,[企業食材CD]
   ,[新食材ID] AS [食材ID]
   FROM [M_食材地区単価] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCD_04
 UNION
  SELECT
    [企業CD]
   ,[企業食材CD]
   ,[旧食材ID] AS [食材ID]
   FROM [M_食材地区単価] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCD_05
) AS [地区食材]
  ON [地区食材].[食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID]
 LEFT JOIN
 (SELECT
    [企業CD]
   ,[企業食材CD]
   ,[新食材ID] AS [食材ID]
   FROM [M_食材店舗単価] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCD_06
 UNION
  SELECT
    [企業CD]
   ,[企業食材CD]
   ,[旧食材ID] AS [食材ID]
   FROM [M_食材店舗単価] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCD_07
 ) AS [店舗食材]
   ON [店舗食材].[食材ID] = [WK_仕入先ﾃﾞｰﾀ取得].[食材ID]
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        $aspitSession = $this->getAspitSession();

        //・企業CD
        if ($criteria['fcmode'] === FcMode::SVR && $criteria['kigyo'] === '0') {
            $sql .= <<<PARTS
 AND EXISTS (
           SELECT 1
             FROM [M_SVR担当店舗] WITH(NOLOCK)
            WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCD_01
              AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :userID_01
              AND [M_SVR担当店舗].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
 )
PARTS;
            $param['kigyoCD_01'] = ['type' => 'int', 'value' => $aspitSession->workComCode()];
            $param['userID_01'] = ['type' => 'str', 'value' => $aspitSession->logonUserId()];
        } else {
            $sql .= <<<PARTS
 AND [WK_仕入先ﾃﾞｰﾀ取得].[企業CD] = :kigyoCD_01
PARTS;
            $param['kigyoCD_01'] = ['type' => 'int', 'value' => $criteria['fcmode'] === FcMode::SVR ? $criteria['kigyo'] : $aspitSession->workComCode()];
        }

        //・ステータス
        if (key_exists('status', $criteria)) {
            //ステータス：ラジオボタン
            if ($criteria['status'] === Tmf420StatusDefine::CONDITION_STATUS_ALL) {
                //全件
                $prefix = '00';
                $sql .= $this->createSqlStatusAndDateBaseDate_insertWorkTable($criteria, $criteria['status'], $prefix);
                $param['kigyoReflectDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['kigyoReflectDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                $param['confirmDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['confirmDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                $param['correctDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['correctDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                $param['registerDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['registerDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
            } else {
                //全件以外
                $sql .= " AND ";
                //WHERE句の生成
                $prefix = '00';
                $sql .= $this->createSqlStatusAndDateBaseDate_insertWorkTable($criteria, $criteria['status'], $prefix);
                $param['dateBaseDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['dateBaseDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
            }
        } else {
            //ステータス（チェックボックス）
            $statusList = [];
            if ($criteria['isYet'] && $criteria['isShonin'] && $criteria['isAlready'] && $criteria['isRemand'] && $criteria['isReject']
                || $criteria['isYet'] && $criteria['isShoninAndNotChecked'] && $criteria['isShoninAndChecked'] && $criteria['isAlready'] && $criteria['isRemand'] && $criteria['isReject']) {
                //全てチェック時、全件指定と同じ
                $prefix = '00';
                $sql .= $this->createSqlStatusAndDateBaseDate_insertWorkTable($criteria, Tmf420StatusDefine::CONDITION_STATUS_ALL, $prefix);
                $param['kigyoReflectDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['kigyoReflectDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                $param['confirmDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['confirmDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                $param['correctDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['correctDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                $param['registerDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                $param['registerDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
            } else {
                //いずれかチェックしていない項目がある
                //未承認
                if ($criteria['isYet']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_BOTH);
                }
                //最終承認済／未チェック
                if ($criteria['isShoninAndNotChecked']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED);
                }
                //最終承認済／チェック済
                if ($criteria['isShoninAndChecked']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_CHECKED);
                }
                //最終承認済
                if ($criteria['isShonin']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED);
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_CHECKED);
                }
                //一次承認済
                if ($criteria['isAlready']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_1ST_UPDATE);
                }
                //差し戻し
                if ($criteria['isRemand']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_REMANDED);
                }
                //却下
                if ($criteria['isReject']) {
                    array_push($statusList, Tmf420StatusDefine::CONDITION_STATUS_REJECTED);
                }
                $sqlWhereList = [];
                foreach ($statusList as $index => $status) {
                    //WHERE句の生成
                    $prefix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
                    $sqlWhereList[] = " ( " . $this->createSqlStatusAndDateBaseDate_insertWorkTable($criteria, $status, $prefix) . " ) ";
                    $param['dateBaseDateFrom_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateFrom'] . ' 00:00:00'];
                    $param['dateBaseDateTo_' . $prefix] = ['type' => 'str', 'value' => $criteria['dateBaseDateTo'] . ' 23:59:59'];
                }
                $sql .= "
   AND ( " . implode(' OR ', $sqlWhereList) . " ) ";
            }
            //未承認（新規／更新）
            switch ($criteria['notShonin']) {
                case '1':
                    //新規のみ :ステータス IN (0,4,6,8)
                    $sql .= "
   AND [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] IN (" . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_INSERT . ", " . Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_INSERT . ", " . Tmf420StatusDefine::DB_STATUS_REMANDED_INSERT . ", " . Tmf420StatusDefine::DB_STATUS_REJECTED_INSERT . ")";
                    break;
                case '2':
                    //更新のみ :ステータス IN (1,5,7,9)
                    $sql .= "
   AND [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] IN (" . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE . ", " . Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_UPDATE . ", " . Tmf420StatusDefine::DB_STATUS_REMANDED_UPDATE . ", " . Tmf420StatusDefine::DB_STATUS_REJECTED_UPDATE . ")";
                    $sql .= $this->createSqlEndDateUpdate_insertWorkTable($criteria);
                    break;
                default:
                    //新規・更新
                    $sql .= $this->createSqlEndDateUpdate_insertWorkTable($criteria);
                    break;
            }
        }

        //検索押下時間
        $sql .= /** @lang text */
            <<<PARTS
   AND ( CASE WHEN ISNULL([WK_仕入先ﾃﾞｰﾀ取得].[修正日付],'') <> ''
         THEN [WK_仕入先ﾃﾞｰﾀ取得].[修正日付]
         ELSE [WK_仕入先ﾃﾞｰﾀ取得].[登録日付] END
   ) <= :searchDateTime
PARTS;
        $param['searchDateTime'] = ['type' => 'str', 'value' => $createDateTime];

        //検索条件の食材承認担当が指定された場合
        switch ($criteria['radioShoninUser']) {
            //ログインユーザーが担当する食材のみ
            case '1':
                $sql .= /** @lang text */
                    <<<PARTS
   AND ([WK_仕入先ﾃﾞｰﾀ取得].[食材承認ﾙｰﾄCD] = 0
    OR EXISTS
     (
     SELECT * FROM [M_食材承認ルート設定] AS [ルート設定]
      INNER JOIN [M_食材承認ルート] AS [ルート]
        ON [ルート設定].[企業CD] = [ルート].[企業CD]
        AND [ルート設定].[食材承認ﾙｰﾄCD] = [ルート].[食材承認ﾙｰﾄCD]
      INNER JOIN [M_食材承認担当ユーザ関連付け] AS [関連付け]
        ON [ルート設定].[企業CD] = [関連付け].[企業CD]
        AND [ルート設定].[食材承認担当CD] = [関連付け].[食材承認担当CD]
      WHERE [関連付けユーザID] = :userID_02
        AND [ルート設定].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
        AND [ルート設定].[食材承認ﾙｰﾄCD] = [WK_仕入先ﾃﾞｰﾀ取得].[食材承認ﾙｰﾄCD]
     )
   )
PARTS;
                $param['userID_02'] = ['type' => 'str', 'value' => $this->getAspitSession()->logonUserId()];
                break;
            //選択ユーザー
            case '2':
                $sql .= /** @lang text */
                    <<<PARTS
   AND EXISTS (
        SELECT *
        FROM [M_食材承認ルート設定] AS [ルート設定]
        WHERE [ルート設定].[食材承認担当CD] = :shoninUserCode
          AND [ルート設定].[企業CD] = [WK_仕入先ﾃﾞｰﾀ取得].[企業CD]
          AND [ルート設定].[食材承認ﾙｰﾄCD] = [WK_仕入先ﾃﾞｰﾀ取得].[食材承認ﾙｰﾄCD]
   )
PARTS;
                $param['shoninUserCode'] = ['type' => 'int', 'value' => $criteria['selectShoninUser']];
                break;
            default:
                break;
        }

        //検索条件の仕入先が指定された場合
        if (is_array($criteria['shiiresaki']) && !in_array('0', $criteria['shiiresaki'], true)) {
            $parameterList = [];
            $i = 0;
            foreach ($criteria['shiiresaki'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':shiiresakiCD_' . $suffix;
                $param['shiiresakiCD_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql .= ' AND [WK_仕入先ﾃﾞｰﾀ取得].[業者CD] IN (' . implode(',', $parameterList) . ')';
        }
        //検索条件の大分類が指定された場合
        if ($criteria['daibunrui'] <> 0) {
            $sql .= /** @lang text */
                <<<PARTS
 AND ([WK_仕入先ﾃﾞｰﾀ取得].[大分類CD] = :daibunruiCD_01
     OR [M_企業食材].[大分類CD] = :daibunruiCD_02)
PARTS;
            $param['daibunruiCD_01'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
            $param['daibunruiCD_02'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //検索条件の中分類が指定された場合
        if ($criteria['chubunrui'] <> 0) {
            $sql .= /** @lang text */
                <<<PARTS
 AND ([WK_仕入先ﾃﾞｰﾀ取得].[中分類CD] = :chubunruiCD_01
     OR [M_企業食材].[中分類CD] = :chubunruiCD_02)
PARTS;
            $param['chubunruiCD_01'] = ['type' => 'int', 'value' => $criteria['chubunrui']];
            $param['chubunruiCD_02'] = ['type' => 'int', 'value' => $criteria['chubunrui']];
        }
        //検索条件の企業食材コードが指定された場合
        switch ($criteria['shokuzaiCodeMethod']) {
            //値指定
            case CodeMethod::VALUE:
                if ($criteria['shokuzaiCodeFrom'] <> "") {
                    $sql .= " AND [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD] = :shokuzaiCodeFrom_01 ";
                    $param['shokuzaiCodeFrom_01'] = ['type' => 'str', 'value' => $criteria['shokuzaiCodeFrom']];
                }
                break;
            //複数指定
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeList'] <> "") {
                    $shokuzaiCodeList = array_values(explode("\r\n", $criteria['shokuzaiCodeList']));
                    $paramShokuzaiCodeList = [];
                    foreach ($shokuzaiCodeList as $i => $value) {
                        $paramShokuzaiCodeList[] = ":shokuzaiCode_" . $i;
                        $param['shokuzaiCode_' . $i] = ['type' => 'str', 'value' => $value];
                    }
                    $sql .= " AND ( [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD] IN (" . implode(', ', $paramShokuzaiCodeList) . "))";
                }
                break;
            //前方一致
            case CodeMethod::FORWARD_MATCH:
                if ($criteria['shokuzaiCodeFrom'] <> "") {
                    $sql .= " AND [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD] like :shokuzaiCodeFrom_02";
                    $param['shokuzaiCodeFrom_02'] = ['type' => 'str', 'value' => $criteria['shokuzaiCodeFrom'] . '%'];
                }
                break;
            //範囲指定
            case CodeMethod::RANGE:
                if ($criteria['shokuzaiCodeFrom'] <> "") {
                    $sql .= " AND [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD] >= :shokuzaiCodeFrom_03";
                    $param['shokuzaiCodeFrom_03'] = ['type' => 'str', 'value' => $criteria['shokuzaiCodeFrom']];
                }
                if ($criteria['shokuzaiCodeTo'] <> "") {
                    $sql .= " AND [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD] <= :shokuzaiCodeTo_01";
                    $param['shokuzaiCodeTo_01'] = ['type' => 'str', 'value' => $criteria['shokuzaiCodeTo']];
                }
                break;
        }

        // 企業食材名称
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $i => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([WK_仕入先ﾃﾞｰﾀ取得].[企業食材名称] like :shokuzaiName_{$suffix}
                                OR [WK_仕入先ﾃﾞｰﾀ取得].[企業食材ｶﾅ名称] like :shokuzaiKana_{$suffix})";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $param['shokuzaiName_' . $suffix] = ['type' => 'str', 'value' => $shokuzaiNameLike];
                    $param['shokuzaiKana_' . $suffix] = ['type' => 'str', 'value' => $shokuzaiNameLike];
                }
            }
            if ($tmpList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        // 表示順
        // ステータスが「処理中」であるものは最優先で検索結果の最後尾へとまわる
        $sorting = ',ROW_NUMBER() OVER ( ORDER BY CASE WHEN [M_処理].[食材ID] IS NULL THEN 0 ELSE 1 END';
        switch ($criteria['sequence']) {
            default:
            case 0:
                //企業食材コード
                $sorting .= ',[WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD],[WK_仕入先ﾃﾞｰﾀ取得].[企業CD]';
                break;
            case 1:
                //大分類
                $sorting .= ',[WK_仕入先ﾃﾞｰﾀ取得].[大分類CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD],[WK_仕入先ﾃﾞｰﾀ取得].[企業CD]';
                break;
            case 2:
                //大分類／中分類
                $sorting .= ',[WK_仕入先ﾃﾞｰﾀ取得].[大分類CD], [WK_仕入先ﾃﾞｰﾀ取得].[中分類CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD],[WK_仕入先ﾃﾞｰﾀ取得].[企業CD]';
                break;
            case 3:
                //仕入先コード
                $sorting .= ',[WK_仕入先ﾃﾞｰﾀ取得].[業者CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD]';
                break;
            case 5:
                //仕入先コード、企業食材コード
                $sorting .= ',[WK_仕入先ﾃﾞｰﾀ取得].[企業CD],[WK_仕入先ﾃﾞｰﾀ取得].[業者CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD],[WK_仕入先ﾃﾞｰﾀ取得].[企業CD]';
                break;
            case 6:
                //仕入先コード、仕入食材コード
                $sorting .= ',[WK_仕入先ﾃﾞｰﾀ取得].[企業CD],[WK_仕入先ﾃﾞｰﾀ取得].[業者CD], [WK_仕入先ﾃﾞｰﾀ取得].[業者食材CD], [WK_仕入先ﾃﾞｰﾀ取得].[企業食材CD],[WK_仕入先ﾃﾞｰﾀ取得].[企業CD]';
                break;

        }
        $sorting .= ') AS 行番号';
        $sql = str_replace(',99999 AS 行番号', $sorting, $sql);

        $param['aspitID'] = ['type' => 'str', 'value' => $this->getAspitID()];
        $param['createDateTime'] = ['type' => 'str', 'value' => $createDateTime];
        if ($criteria['fcmode'] !== FcMode::SVR) {
            for ($i = 2; $i <= 7; $i++) {
                $param['kigyoCD_' . sprintf('%02d', $i)] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
            }
        }

        //プリペアドステートメント（※タイムアウトを60秒に指定）
        $stmt = $this->prepare($sql, 60);
        foreach ($param as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        //登録処理実行
        return $stmt->executeSql();
    }

    /**
     * SVRの場合のみ、モードチェックを更新する
     *
     * @param string $createDateTime [WM_食材承認一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkTableModeCheck(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_食材承認一覧]
   SET [モードチェック] =
       CASE WHEN EXISTS(
                        SELECT 1
                          FROM [M_企業食材] WITH(NOLOCK)
                         WHERE [M_企業食材].[企業CD] = [WM_食材承認一覧].[企業CD]
                           AND ([M_企業食材].[旧食材ID] = [WM_食材承認一覧].[食材ID] OR [M_企業食材].[新食材ID] = [WM_食材承認一覧].[食材ID])
                       )
            THEN 1
            ELSE CASE WHEN [企業CD_地区食材] IS NULL
                      THEN CASE WHEN [企業CD_店舗食材] IS NULL
                                THEN 0
                                ELSE 1 END
                      ELSE 1 END
             END
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * insertWorkTable()のステータスと対象期間WHERE句を返す。
     *
     * @param array  $criteria 検索条件（画面からのリクエストデータ）
     * @param string $status   検索条件：ステータス
     * @param string $prefix   プレフィックス
     * @return string
     */
    private function createSqlStatusAndDateBaseDate_insertWorkTable(array $criteria, string $status, string $prefix): string
    {
        $sql = "";
        switch ($status) {
            case Tmf420StatusDefine::CONDITION_STATUS_ALL:
                //全件
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_INSERT:
                //未承認（新規のみ）
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = " . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_INSERT;
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_UPDATE:
                //未承認（更新のみ）
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = " . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE;
                $sql .= " AND ISNULL([M_履歴].[ステータス], 0) <> 9 ";
                $sql .= $this->createSqlEndDateUpdate_insertWorkTable($criteria);
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_BOTH:
                //未承認（新規／更新）
                $sql .=
                    " ( [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = " . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_INSERT
                    . "     OR [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] =" . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE
                    . $this->createSqlEndDateUpdate_insertWorkTable($criteria)
                    . " )";
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED:
                //未チェック
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = " . Tmf420StatusDefine::DB_STATUS_APPROVED;
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_CHECKED:
                //チェック済
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = " . Tmf420StatusDefine::DB_STATUS_CHECKED;
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_APPROVED:
                //承認済
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] = " . Tmf420StatusDefine::DB_STATUS_APPROVED;
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_1ST_UPDATE:
                //一次承認
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] IN (" . Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_INSERT . "," . Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_UPDATE . ")";
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_REMANDED:
                //差し戻し
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] IN (" . Tmf420StatusDefine::DB_STATUS_REMANDED_INSERT . "," . Tmf420StatusDefine::DB_STATUS_REMANDED_UPDATE . ")";
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_REJECTED:
                //却下
                $sql .= " [WK_仕入先ﾃﾞｰﾀ取得].[ステータス] IN (" . Tmf420StatusDefine::DB_STATUS_REJECTED_INSERT . ", " . Tmf420StatusDefine::DB_STATUS_REJECTED_UPDATE . ")";
                break;
        }

        //対象期間
        if ($criteria['dateBaseDateFrom'] === '') {
            $criteria['dateBaseDateFrom'] = '1900/01/01';
        }
        if ($criteria['dateBaseDateTo'] === '') {
            $criteria['dateBaseDateTo'] = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        switch ($status) {
            case Tmf420StatusDefine::CONDITION_STATUS_ALL:
                $sql .= "
 AND ( [WK_仕入先ﾃﾞｰﾀ取得].[企業反映日付] BETWEEN :kigyoReflectDateFrom_{$prefix} AND :kigyoReflectDateTo_{$prefix}
    OR [WK_仕入先ﾃﾞｰﾀ取得].[確認日付] BETWEEN :confirmDateFrom_{$prefix} AND :confirmDateTo_{$prefix}
    OR [WK_仕入先ﾃﾞｰﾀ取得].[修正日付] BETWEEN :correctDateFrom_{$prefix} AND :correctDateTo_{$prefix}
    OR [WK_仕入先ﾃﾞｰﾀ取得].[登録日付] BETWEEN :registerDateFrom_{$prefix} AND :registerDateTo_{$prefix}
 )
                ";
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED:
                //未チェック
                $sql .= /** @lang text */
                    <<<PARTS
 AND ( [WK_仕入先ﾃﾞｰﾀ取得].[確認日付] IS NULL
       OR [WK_仕入先ﾃﾞｰﾀ取得].[確認日付] < [WK_仕入先ﾃﾞｰﾀ取得].[企業反映日付]
 )
 AND [WK_仕入先ﾃﾞｰﾀ取得].[企業反映日付] BETWEEN :dateBaseDateFrom_{$prefix} AND :dateBaseDateTo_{$prefix}
PARTS;
                break;
            case Tmf420StatusDefine::CONDITION_STATUS_CHECKED:
                //チェック済
                $sql .= /** @lang text */
                    <<<PARTS
 AND [WK_仕入先ﾃﾞｰﾀ取得].[確認日付] IS NOT NULL
 AND [WK_仕入先ﾃﾞｰﾀ取得].[確認日付] > [WK_仕入先ﾃﾞｰﾀ取得].[企業反映日付]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[確認日付] BETWEEN :dateBaseDateFrom_{$prefix} AND :dateBaseDateTo_{$prefix}
PARTS;
                break;
            default:
                $sql .= /** @lang text */
                    <<<PARTS
 AND (
     ( CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[登録日付] > ISNULL([WK_仕入先ﾃﾞｰﾀ取得].[修正日付], '1900/01/01 00:00:00')
            THEN [WK_仕入先ﾃﾞｰﾀ取得].[登録日付]
            ELSE [WK_仕入先ﾃﾞｰﾀ取得].[修正日付] END
     ) >= :dateBaseDateFrom_{$prefix}
     AND ( CASE WHEN [WK_仕入先ﾃﾞｰﾀ取得].[登録日付] > ISNULL([WK_仕入先ﾃﾞｰﾀ取得].[修正日付], '1900/01/01 00:00:00')
                THEN [WK_仕入先ﾃﾞｰﾀ取得].[登録日付]
                ELSE [WK_仕入先ﾃﾞｰﾀ取得].[修正日付] END
     ) <= :dateBaseDateTo_{$prefix}
 )
PARTS;
        }
        return $sql;
    }

    /**
     * insertWorkTable()の取扱終了日の更新WHERE句を返す。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return string 生成SQL
     */
    private function createSqlEndDateUpdate_insertWorkTable(array $criteria): string
    {
        if ($criteria['onlyEndDateUpdate'] === $criteria['expectEndDateUpdate']) {
            //いずれか片方のみの選択を許す
            return "";
        }

        $sql = "";
        if ($criteria['onlyEndDateUpdate']) {
            //取扱終了日の更新のみ
            $sql .= /** @lang text */
                <<<PARTS
 AND [WK_仕入先ﾃﾞｰﾀ取得].[相場品区分] = [WK_仕入先ﾃﾞｰﾀ取得].[業者相場品区分]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[新単価開始日] = [WK_仕入先ﾃﾞｰﾀ取得].[業者新単価開始日]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[本部旧売価] = [WK_仕入先ﾃﾞｰﾀ取得].[業者本部旧売価]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[本部新売価] = [WK_仕入先ﾃﾞｰﾀ取得].[業者本部新売価]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[店舗旧売価] = [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧売価]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[店舗新売価] = [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新売価]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[店舗旧単価適用区分] = [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧単価適用区分]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[店舗新単価適用区分] = [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新単価適用区分]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[単価単位] = [WK_仕入先ﾃﾞｰﾀ取得].[業者単価単位]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[発注入数] = [WK_仕入先ﾃﾞｰﾀ取得].[業者発注入数]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[発注単位] = [WK_仕入先ﾃﾞｰﾀ取得].[業者発注単位]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[消費税区分] = [WK_仕入先ﾃﾞｰﾀ取得].[業者消費税区分]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[発注区分] = [WK_仕入先ﾃﾞｰﾀ取得].[業者発注区分]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[物流区分] = [WK_仕入先ﾃﾞｰﾀ取得].[業者物流区分]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[新二次店開始日] = [WK_仕入先ﾃﾞｰﾀ取得].[業者新二次店開始日]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[二次店仕入先CD] = [WK_仕入先ﾃﾞｰﾀ取得].[業者二次店仕入先CD]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[小数発注] = [WK_仕入先ﾃﾞｰﾀ取得].[業者小数発注]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[備考] = [WK_仕入先ﾃﾞｰﾀ取得].[業者備考]
 AND [WK_仕入先ﾃﾞｰﾀ取得].[取扱開始日] = [WK_仕入先ﾃﾞｰﾀ取得].[業者取扱開始日]
PARTS;
        }
        if ($criteria['expectEndDateUpdate']) {
            //取扱終了日の更新を除く
            $sql .= /** @lang text */
                <<<PARTS
 AND ( [WK_仕入先ﾃﾞｰﾀ取得].[相場品区分] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者相場品区分]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[新単価開始日] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者新単価開始日]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[本部旧売価] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者本部旧売価]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[本部新売価] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者本部新売価]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[店舗旧売価] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧売価]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[店舗新売価] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新売価]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[店舗旧単価適用区分] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗旧単価適用区分]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[店舗新単価適用区分] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者店舗新単価適用区分]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[単価単位] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者単価単位]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[発注入数] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者発注入数]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[発注単位] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者発注単位]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[消費税区分] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者消費税区分]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[発注区分] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者発注区分]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[物流区分] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者物流区分]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[新二次店開始日] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者新二次店開始日]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[二次店仕入先CD] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者二次店仕入先CD]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[小数発注] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者小数発注]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[備考] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者備考]
  OR [WK_仕入先ﾃﾞｰﾀ取得].[取扱開始日] <> [WK_仕入先ﾃﾞｰﾀ取得].[業者取扱開始日]
 )
PARTS;
        }
        return $sql;
    }

    /**
     * 引き上げ承認フラグの設定
     *
     * ※承認モードの場合にのみ呼び出される想定
     *
     * @param string $createDateTime [WM_食材承認一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateOverwriteShoninFlag(string $createDateTime)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者の場合、未承認、一次承認、差し戻しの食材にフラグを立てる
            $sql = <<<SQL
UPDATE [WM_食材承認一覧]
SET
   [引上げ承認対象ﾌﾗｸﾞ] = 1
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [ステータス] IN (0,1,4,5,6,7)
SQL;
        } else {
            //管理者でない場合は、[引上げ承認使用有無] = 1の場合に限り、未承認、差し戻しの食材にフラグを立てる
            $sql = <<<SQL
UPDATE [WM_食材承認一覧]
SET
   [引上げ承認対象ﾌﾗｸﾞ] = 1
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [ステータス] IN (0,1,6,7)
  AND EXISTS
  (
      SELECT * FROM [M_企業修正] WITH(NOLOCK)
      WHERE [企業CD] = [WM_食材承認一覧].[企業CD]
        AND [引上げ承認使用有無] = 1
  )
  AND EXISTS
  (SELECT * FROM [M_食材承認ルート設定] WITH(NOLOCK)
    INNER JOIN [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)
       ON [M_食材承認担当ユーザ関連付け].[企業CD] = [M_食材承認ルート設定].[企業CD]
      AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認ルート設定].[食材承認担当CD]
    WHERE [M_食材承認ルート設定].[企業CD] = [WM_食材承認一覧].[企業CD]
      AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [WM_食材承認一覧].[食材承認ﾙｰﾄCD]
      AND [M_食材承認ルート設定].[承認段階] = 2
      AND [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = :logonUserId
  )
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 承認権限ありﾌﾗｸﾞの設定
     *
     * @param string $createDateTime     [WM_食材承認一覧].[作成日時]
     * @param bool   $isCheckMode        チェック起動
     * @param array  $kigyoMasterSetting M_企業修正
     * @param string $fcmode             fcmode
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateShoninAuthorityFlag(string $createDateTime, bool $isCheckMode, array $kigyoMasterSetting, string $fcmode)
    {
        $sql =
            <<<SQL
UPDATE [WM_食材承認一覧]
SET
   [承認権限ありﾌﾗｸﾞ] = 1
FROM (
  SELECT
   *
   , :shoninStage AS [食材承認ルート設定使用段階]
  FROM [WM_食材承認一覧]
  WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
) AS [WK_承認一覧]
LEFT JOIN (
  SELECT
    [ルート設定].[企業CD]
  , [ルート設定].[食材承認ﾙｰﾄCD]
  , MAX(CASE WHEN ISNULL([ルート設定].[承認段階], 0) = 1 THEN 1 ELSE 0 END) AS [承認1段階担当可]
  , MAX(CASE WHEN ISNULL([ルート設定].[承認段階], 0) = 2 THEN 1 ELSE 0 END) AS [承認2段階担当可]
  FROM [M_食材承認ルート設定] AS [ルート設定]
  LEFT JOIN [M_食材承認担当ユーザ関連付け] AS [関連付け]
    ON [ルート設定].[企業CD] = [関連付け].[企業CD]
    AND [ルート設定].[食材承認担当CD] = [関連付け].[食材承認担当CD]
  WHERE [ルート設定].[企業CD] = :kigyoCode
    AND [関連付け].[関連付けﾕｰｻﾞID] = :userID
  GROUP BY [ルート設定].[企業CD], [食材承認ﾙｰﾄCD]
) AS [WK_承認段階]
  ON [WK_承認一覧].[企業CD] = [WK_承認段階].[企業CD]
  AND [WK_承認一覧].[食材承認ﾙｰﾄCD] = [WK_承認段階].[食材承認ﾙｰﾄCD]
WHERE [WM_食材承認一覧].[作成日時] = [WK_承認一覧].[作成日時]
  AND [WM_食材承認一覧].[AspitID] = [WK_承認一覧].[AspitID]
  AND [WM_食材承認一覧].[食材ID] = [WK_承認一覧].[食材ID]
  AND [WM_食材承認一覧].[処理中ﾌﾗｸﾞ] = 0
SQL;
        if ($fcmode === FcMode::SVR) {
            //svrの場合は、行ごとに企業修正から取得
            $search = ':shoninStage AS [食材承認ルート設定使用段階]';
            $replace = <<<PARTS
(
 SELECT [食材承認ルート設定使用段階]
   FROM [M_企業修正] WITH(NOLOCK)
  WHERE [M_企業修正].[企業CD] = [WM_食材承認一覧].[企業CD]
)  AS [食材承認ルート設定使用段階]
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }
        if ($isCheckMode) {
            $sql .= "
  AND [WM_食材承認一覧].[ステータス] = 2 ";
        } else {
            if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
                //管理者ログイン
                $sql .= "
  AND [WM_食材承認一覧].[ステータス] IN (0, 1, 4, 5, 6, 7) ";
            } else {
                $sql .= "
  AND (
           ([WK_承認一覧].[食材承認ルート設定使用段階] = 0 OR [WM_食材承認一覧].[食材承認ﾙｰﾄCD] = 0)
        AND [WM_食材承認一覧].[ステータス] IN (0, 1, 4, 5, 6, 7)
     OR
            [WK_承認一覧].[食材承認ルート設定使用段階] > 0
        AND [WM_食材承認一覧].[食材承認ﾙｰﾄCD] <> 0
        AND [WM_食材承認一覧].[ステータス] IN (4, 5)
        AND [WK_承認段階].[承認2段階担当可] = 1
     OR
            [WK_承認一覧].[食材承認ルート設定使用段階] > 0
        AND [WM_食材承認一覧].[食材承認ﾙｰﾄCD] <> 0
        AND [WM_食材承認一覧].[ステータス] IN (0, 1, 6, 7)
        AND [WK_承認段階].[承認1段階担当可] = 1
  )";
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($fcmode !== FcMode::SVR) {
            $stmt->bindIntValue('shoninStage', $kigyoMasterSetting['食材承認ルート設定使用段階']);
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());

        //更新処理実行
        $stmt->executeSql();
    }


    /**
     * チェックがページ外にあるかどうかを確認する
     *
     * @param string     $createDateTime [WM_食材承認一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableCheck(string $createDateTime, PagingItem $pagingData)
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WM_食材承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [処理対象ﾌﾗｸﾞ] = 1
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
     * [WM_食材承認一覧]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime     [WM_食材承認一覧].[作成日時]
     * @param PagingItem $pagingData         ページネーション用
     * @param array      $kigyoMasterSetting M_企業修正
     * @param string     $fcmode             fcmode
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisaiShoninList(string $createDateTime, PagingItem $pagingData, array $kigyoMasterSetting, string $fcmode): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_食材承認一覧] WITH(NOLOCK)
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
        } else if ($pagingData->total > Tmf420Controller::SEARCH_RESULT_LIMIT) {
            return $pagingData;
        }

        if ($kigyoMasterSetting['食の安心情報ｻｰﾋﾞｽ使用区分'] > 0 && $fcmode !== FcMode::SVR) {
            //FDB系項目の設定
            //※FDB系項目は画面遷移用にしか使用しないため、
            //  selectSearchMeisaiShoninList()のタイミングでワークを更新する
            //※※食の安心画面はSVR非対応なので更新しない
            $this->updateFdbColumns($createDateTime, $pagingData);
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [作成日時]
,[AspitID]
,[ステータス]
,[登録日付]
,[修正日付]
,[企業反映日付]
,[確認日付]
,[仕入先略称]
,[企業CD]
,[企業食材CD]
,[企業食材名称_企業]
,[企業食材名称_仕入先]
,[企業食材ｶﾅ名称_仕入先]
,[規格]
,[仕入先新単価開始日]
,[仕入先本部旧売価]
,[仕入先店舗旧売価]
,[仕入先本部新売価]
,[仕入先店舗新売価]
,[新単価開始日]
,[本部旧売価]
,[店舗旧売価]
,[本部新売価]
,[店舗新売価]
,[仕入先CD]
,[仕入先食材CD]
,[食材ID]
,[取扱開始日]
,[取扱終了日]
,[大分類CD_仕入先]
,[大分類名称_仕入先]
,[中分類CD_仕入先]
,[中分類名称_仕入先]
,[大分類CD_企業]
,[大分類名称_企業]
,[中分類CD_企業]
,[中分類名称_企業]
,[相場品区分]
,[仕入先相場品区分]
,[諸口区分]
,[相場品使用区分]
,[単価単位]
,[単位名称]
,[仕入先単価単位]
,[仕入先単位名称]
,[企業更新ﾌﾗｸﾞ]
,[仕入先委任ﾌﾗｸﾞ]
,[モードチェック]
,[企業CD_地区食材]
,[企業CD_店舗食材]
,[仕入先店舗旧単価適用区分]
,[仕入先店舗新単価適用区分]
,[店舗旧単価適用区分]
,[店舗新単価適用区分]
,[仕入先取扱開始日]
,[仕入先取扱終了日]
,[仕入先本部旧売価_2価目]
,[仕入先本部新売価_2価目]
,[仕入先店舗旧売価_2価目]
,[仕入先店舗新売価_2価目]
,[仕入先店舗旧単価適用区分_2価目]
,[仕入先店舗新単価適用区分_2価目]
,[仕入先本部旧売価_3価目]
,[仕入先本部新売価_3価目]
,[仕入先店舗旧売価_3価目]
,[仕入先店舗新売価_3価目]
,[仕入先店舗旧単価適用区分_3価目]
,[仕入先店舗新単価適用区分_3価目]
,[本部旧売価_2価目]
,[本部新売価_2価目]
,[店舗旧売価_2価目]
,[店舗新売価_2価目]
,[店舗旧単価適用区分_2価目]
,[店舗新単価適用区分_2価目]
,[本部旧売価_3価目]
,[本部新売価_3価目]
,[店舗旧売価_3価目]
,[店舗新売価_3価目]
,[店舗旧単価適用区分_3価目]
,[店舗新単価適用区分_3価目]
,[仕入先企業食材_単価_2価目有無]
,[仕入先企業食材_単価_3価目有無]
,[承認2重化使用ﾌﾗｸﾞ]
,[自動付番区分]
,[企業食材CD桁数区分]
,[企業食材CD桁数]
,[企業食材CD頭文字区分]
,[企業食材CD頭文字]
,[使用コード範囲区分]
,[使用コード範囲開始]
,[使用コード範囲終了]
,[食材中分類必須区分]
,[処理対象ﾌﾗｸﾞ]
,[入力企業食材CD]
,[選択大分類CD]
,[選択中分類CD]
,[処理中ﾌﾗｸﾞ]
,[行番号]
,[食材承認ﾙｰﾄCD]
,[食材承認ﾙｰﾄ名]
,[引上げ承認対象ﾌﾗｸﾞ]
,[承認権限ありﾌﾗｸﾞ]
,[発注単位]
,[発注単位名称]
,[発注入数]
,[発注単位_2価目]
,[発注単位名称_2価目]
,[発注入数_2価目]
,[発注単位_3価目]
,[発注単位名称_3価目]
,[発注入数_3価目]
,[仕入先発注単位]
,[仕入先発注単位名称]
,[仕入先発注入数]
,[仕入先単価単位_2価目]
,[仕入先単価単位名称_2価目]
,[仕入先発注単位_2価目]
,[仕入先発注単位名称_2価目]
,[仕入先発注入数_2価目]
,[仕入先単価単位_3価目]
,[仕入先単価単位名称_3価目]
,[仕入先発注単位_3価目]
,[仕入先発注単位名称_3価目]
,[仕入先発注入数_3価目]
,[FDB業者コード]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ITFコード]
,[FDBFLG]
,[登録フラグ]
,[品質非公開フラグ設定]
,[価格非公開フラグ設定]
,[前回食材承認ﾙｰﾄCD]
,[企業略称]
  FROM [WM_食材承認一覧] WITH(NOLOCK)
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

        //[WM_食材承認一覧]リストデータを明細表示用に変換
        $pagingData->data = $this->convertShoninListData($data);

        return $pagingData;
    }

    /**
     * [WM_食材承認一覧]リストデータを明細表示用に変換する。
     *
     * @param array $data 変換前の[WM_食材承認一覧]リストデータ
     * @return array      変換後の[WM_食材承認一覧]リストデータ
     */
    private function convertShoninListData(array $data): array
    {
        // MAX食材ID枝番の取得
        $maxTankaNum = array_reduce($data, function ($carry, $row) {
            if ($carry < 2 && $this->notEmpty($row['仕入先企業食材_単価_2価目有無'])) {
                $carry = 2;
            }
            if ($carry < 3 && $this->notEmpty($row['仕入先企業食材_単価_3価目有無'])) {
                $carry = 3;
            }
            return $carry;
        }, 1);

        foreach ($data as &$row) {
            $row += [
                '取扱開始日_class'     => '',
                '取扱終了日_class'     => '',
                '企業食材名_class'     => '',
                '大分類_class'         => '',
                '中分類_class'         => '',
                '食材承認ルート_class' => '',
                '単価単位_class'       => '',
                '発注単位_class'       => '',
                '発注入数_class'       => '',
                '本部単価_class'       => '',
                '店舗単価_class'       => '',
                '新単価開始日_class'   => '',
                '本部新単価_class'     => '',
                '店舗新単価_class'     => '',
                '2価単価単位_class'    => '',
                '2価発注単位_class'    => '',
                '2価発注入数_class'    => '',
                '2価本部単価_class'    => '',
                '2価店舗単価_class'    => '',
                '2価本部新単価_class'  => '',
                '2価店舗新単価_class'  => '',
                '3価単価単位_class'    => '',
                '3価発注単位_class'    => '',
                '3価発注入数_class'    => '',
                '3価本部単価_class'    => '',
                '3価店舗単価_class'    => '',
                '3価本部新単価_class'  => '',
                '3価店舗新単価_class'  => '',
            ];

            $row['企業反映日付'] = self::date_format($row['企業反映日付']);
            $row['変更日_text'] = self::date_format($row['修正日付'] ?: $row['登録日付']);
            // 仕入先を使用する条件
            $isShiiresakiUpdated = !$row['モードチェック'] || ($row['変更日_text'] > $row['企業反映日付']);
            $isShiiresakiDelegated = !$row['モードチェック'] || ($row['仕入先委任ﾌﾗｸﾞ'] === '1');
            //新単価の有効無効
            $useNewTanka = ($isShiiresakiUpdated ? $row['仕入先新単価開始日'] : $row['新単価開始日']) < '9999/99/99';
            //２価の有効無効
            $useTanka_2 = ($maxTankaNum >= 2) && ($isShiiresakiUpdated ? $row['仕入先発注単位名称_2価目'] : $row['発注単位名称_2価目']);
            //３価の有効無効
            $useTanka_3 = ($maxTankaNum >= 3) && ($isShiiresakiUpdated ? $row['仕入先発注単位名称_3価目'] : $row['発注単位名称_3価目']);

            if ($row['ステータス'] === Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE) {
                //ステータス=1の場合、色変更の可能性あり
                //仕入先と企業で異なる値の場合、赤文字にする
                if ($row['仕入先取扱開始日'] <> $row['取扱開始日']) {
                    $row['取扱開始日_class'] = 'text-difference';
                }
                if ($row['仕入先取扱終了日'] <> $row['取扱終了日']) {
                    $row['取扱終了日_class'] = 'text-difference';
                }
                if ($row['企業食材名称_仕入先'] <> $row['企業食材名称_企業'] && $row['仕入先委任ﾌﾗｸﾞ'] === '1') {
                    $row['企業食材名_class'] = 'text-difference';
                }
                if ($row['大分類名称_仕入先'] <> $row['大分類名称_企業'] && $row['仕入先委任ﾌﾗｸﾞ'] === '1') {
                    $row['大分類_class'] = 'text-difference';
                }
                if ($row['中分類名称_仕入先'] <> $row['中分類名称_企業'] && $row['仕入先委任ﾌﾗｸﾞ'] === '1') {
                    $row['中分類_class'] = 'text-difference';
                }
                if ($row['前回食材承認ﾙｰﾄCD'] <> $row['食材承認ﾙｰﾄCD']) {
                    $row['食材承認ルート_class'] = 'text-difference';
                }
                if ($row['仕入先単位名称'] <> $row['単位名称']) {
                    $row['単価単位_class'] = 'text-difference';
                }
                if ($row['仕入先発注単位名称'] <> $row['発注単位名称']) {
                    $row['発注単位_class'] = 'text-difference';
                }
                if ($row['仕入先発注入数'] <> $row['発注入数']) {
                    $row['発注入数_class'] = 'text-difference';
                }
                if ($row['仕入先本部旧売価'] <> $row['本部旧売価']) {
                    $row['本部単価_class'] = 'text-difference';
                }
                if ($row['仕入先店舗旧売価'] <> $row['店舗旧売価']) {
                    $row['店舗単価_class'] = 'text-difference';
                }
                if ($row['仕入先新単価開始日'] <> $row['新単価開始日']) {
                    $row['新単価開始日_class'] = 'text-difference';
                }
                if ($useNewTanka) {
                    if ($row['仕入先本部新売価'] <> $row['本部新売価']) {
                        $row['本部新単価_class'] = 'text-difference';
                    }
                    if ($row['仕入先店舗新売価'] <> $row['店舗新売価']) {
                        $row['店舗新単価_class'] = 'text-difference';
                    }
                }
                if ($useTanka_2) {
                    if ($row['仕入先単価単位名称_2価目'] <> $row['単位名称']) {
                        $row['2価単価単位_class'] = 'text-difference';
                    }
                    if ($row['仕入先発注単位名称_2価目'] <> $row['発注単位名称_2価目']) {
                        $row['2価発注単位_class'] = 'text-difference';
                    }
                    if ($row['仕入先発注入数_2価目'] <> $row['発注入数_2価目']) {
                        $row['2価発注入数_class'] = 'text-difference';
                    }
                    if ($row['仕入先本部旧売価_2価目'] <> $row['本部旧売価_2価目']) {
                        $row['2価本部単価_class'] = 'text-difference';
                    }
                    if ($row['仕入先店舗旧売価_2価目'] <> $row['店舗旧売価_2価目']) {
                        $row['2価店舗単価_class'] = 'text-difference';
                    }
                }
                if ($useTanka_2 && $useNewTanka) {
                    if ($row['仕入先本部新売価_2価目'] <> $row['本部新売価_2価目']) {
                        $row['2価本部新単価_class'] = 'text-difference';
                    }
                    if ($row['仕入先店舗新売価_2価目'] <> $row['店舗新売価_2価目']) {
                        $row['2価店舗新単価_class'] = 'text-difference';
                    }
                }
                if ($useTanka_3) {
                    if ($row['仕入先単価単位名称_3価目'] <> $row['単位名称']) {
                        $row['3価単価単位_class'] = 'text-difference';
                    }
                    if ($row['仕入先発注単位名称_3価目'] <> $row['発注単位名称_3価目']) {
                        $row['3価発注単位_class'] = 'text-difference';
                    }
                    if ($row['仕入先発注入数_3価目'] <> $row['発注入数_3価目']) {
                        $row['3価発注入数_class'] = 'text-difference';
                    }
                    if ($row['仕入先本部旧売価_3価目'] <> $row['本部旧売価_3価目']) {
                        $row['3価本部単価_class'] = 'text-difference';
                    }
                    if ($row['仕入先店舗旧売価_3価目'] <> $row['店舗旧売価_3価目']) {
                        $row['3価店舗単価_class'] = 'text-difference';
                    }
                }
                if ($useTanka_3 && $useNewTanka) {
                    if ($row['仕入先本部新売価_3価目'] <> $row['本部新売価_3価目']) {
                        $row['3価本部新単価_class'] = 'text-difference';
                    }
                    if ($row['仕入先店舗新売価_3価目'] <> $row['店舗新売価_3価目']) {
                        $row['3価店舗新単価_class'] = 'text-difference';
                    }
                }
            }

            //明細表示用
            $row['取扱開始日_text'] = self::date_format(($row['取扱開始日_class'] === 'text-difference') ? $row['仕入先取扱開始日'] : $row['取扱開始日']);
            $row['取扱終了日_text'] = self::date_format(($row['取扱終了日_class'] === 'text-difference') ? $row['仕入先取扱終了日'] : $row['取扱終了日']);
            if (($row['取扱終了日_class'] === 'text-difference') && !$row['取扱終了日_text']) {
                $row['取扱終了日_text'] = '終了日解除';
            }
            $row['企相_text'] = ($row['諸口区分'] === '1') ? '諸口' : ['通常', '通相', '相場'][(int)$row['相場品区分']];
            $row['仕相_text'] = ($row['諸口区分'] === '1') ? '諸口' : ['通常', '通相', '相場'][(int)$row['仕入先相場品区分']];
            $row['企業食材名_text'] = $isShiiresakiDelegated ? $row['企業食材名称_仕入先'] : $row['企業食材名称_企業'];
            $row['大分類_text'] = $isShiiresakiDelegated ? $row['大分類名称_仕入先'] : $row['大分類名称_企業'];
            $row['大分類CD'] = $isShiiresakiUpdated ? $row['大分類CD_仕入先'] : $row['大分類CD_企業'];
            $row['中分類_text'] = $isShiiresakiDelegated ? $row['中分類名称_仕入先'] : $row['中分類名称_企業'];
            $row['中分類CD'] = $isShiiresakiUpdated ? $row['中分類CD_仕入先'] : $row['中分類CD_企業'];
            if (($row['食材承認ルート_class'] === 'text-difference') && !$row['食材承認ﾙｰﾄ名']) {
                $row['食材承認ﾙｰﾄ名'] = '承認ルート解除';
            }
            $row['単価単位'] = $isShiiresakiUpdated ? $row['仕入先単位名称'] : $row['単位名称'];
            $row['発注単位'] = $isShiiresakiUpdated ? $row['仕入先発注単位名称'] : $row['発注単位名称'];
            $row['発注入数'] = self::number_format($isShiiresakiUpdated ? $row['仕入先発注入数'] : $row['発注入数'], 3);
            $row['本部単価'] = self::number_format($isShiiresakiUpdated ? $row['仕入先本部旧売価'] : $row['本部旧売価'], 2);
            $row['店舗単価'] = self::number_format($isShiiresakiUpdated ? $row['仕入先店舗旧売価'] : $row['店舗旧売価'], 2);
            $row['単価適用区分'] = $isShiiresakiUpdated ? $row['仕入先店舗旧単価適用区分'] : $row['店舗旧単価適用区分'];
            $row['単価適用区分_text'] = !is_null($row['単価適用区分']) ? '(' . TankaKubun::getList()[$row['単価適用区分']] . ')' : '';
            $row['店舗単価_calc'] = self::calcTankaKubun($row['本部単価'], $row['店舗単価'], $row['単価適用区分']);
            $row['新単価開始日'] = self::date_format($isShiiresakiUpdated ? $row['仕入先新単価開始日'] : $row['新単価開始日']);
            if ($useNewTanka) {
                $row['新単価開始日_text'] = self::date_format($row['新単価開始日']);
                $row['本部新単価'] = self::number_format($isShiiresakiUpdated ? $row['仕入先本部新売価'] : $row['本部新売価'], 2);
                $row['店舗新単価'] = self::number_format($isShiiresakiUpdated ? $row['仕入先店舗新売価'] : $row['店舗新売価'], 2);
                $row['新単価適用区分'] = $isShiiresakiUpdated ? $row['仕入先店舗新単価適用区分'] : $row['店舗新単価適用区分'];
                $row['新単価適用区分_text'] = !is_null($row['新単価適用区分']) ? '(' . TankaKubun::getList()[$row['新単価適用区分']] . ')' : '';
                $row['店舗新単価_calc'] = self::calcTankaKubun($row['本部新単価'], $row['店舗新単価'], $row['新単価適用区分']);
            } else {
                $row['新単価開始日_text'] = '';
                $row['本部新単価'] = '';
                $row['店舗新単価'] = '';
                $row['新単価適用区分'] = '';
                $row['新単価適用区分_text'] = '';
                $row['店舗新単価_calc'] = '';
            }

            if ($useTanka_2) {
                $row['2価発注単位'] = $isShiiresakiUpdated ? $row['仕入先発注単位名称_2価目'] : $row['発注単位名称_2価目'];
                $row['2価単価単位'] = $isShiiresakiUpdated ? $row['仕入先単価単位名称_2価目'] : $row['単位名称'];
                $row['2価発注入数'] = self::number_format($isShiiresakiUpdated ? $row['仕入先発注入数_2価目'] : $row['発注入数_2価目'], 3);
                $row['2価本部単価'] = self::number_format($row['仕入先本部旧売価_2価目'], 2);
                $row['2価店舗単価'] = self::number_format($row['仕入先店舗旧売価_2価目'], 2);
                $row['2価単価適用区分'] = $row['仕入先店舗旧単価適用区分_2価目'];
                $row['2価単価適用区分_text'] = !is_null($row['2価単価適用区分']) ? '(' . TankaKubun::getList()[$row['2価単価適用区分']] . ')' : '';
                $row['2価店舗単価_calc'] = self::calcTankaKubun($row['2価本部単価'], $row['2価店舗単価'], $row['2価単価適用区分']);
            } else {
                $row['2価発注単位'] = '';
                $row['2価単価単位'] = '';
                $row['2価発注入数'] = '';
                $row['2価本部単価'] = '';
                $row['2価店舗単価'] = '';
                $row['2価単価適用区分'] = '';
                $row['2価単価適用区分_text'] = '';
                $row['2価店舗単価_calc'] = '';
            }
            if ($useTanka_2 && $useNewTanka) {
                $row['2価新単価開始日_text'] = $row['新単価開始日'];
                $row['2価本部新単価'] = self::number_format($row['仕入先本部新売価_2価目'], 2);
                $row['2価店舗新単価'] = self::number_format($row['仕入先店舗新売価_2価目'], 2);
                $row['2価新単価適用区分'] = $row['仕入先店舗新単価適用区分_2価目'];
                $row['2価新単価適用区分_text'] = !is_null($row['2価新単価適用区分']) ? '(' . TankaKubun::getList()[$row['2価新単価適用区分']] . ')' : '';
                $row['2価店舗新単価_calc'] = self::calcTankaKubun($row['2価本部新単価'], $row['2価店舗新単価'], $row['2価新単価適用区分']);
            } else {
                $row['2価新単価開始日_text'] = '';
                $row['2価本部新単価'] = '';
                $row['2価店舗新単価'] = '';
                $row['2価新単価適用区分'] = '';
                $row['2価新単価適用区分_text'] = '';
                $row['2価店舗新単価_calc'] = '';
            }

            if ($useTanka_3) {
                $row['3価発注単位'] = $isShiiresakiUpdated ? $row['仕入先発注単位名称_3価目'] : $row['発注単位名称_3価目'];
                $row['3価単価単位'] = $isShiiresakiUpdated ? $row['仕入先単価単位名称_3価目'] : $row['単位名称'];
                $row['3価発注入数'] = self::number_format($isShiiresakiUpdated ? $row['仕入先発注入数_3価目'] : $row['発注入数_3価目'], 3);
                $row['3価本部単価'] = self::number_format($row['仕入先本部旧売価_3価目'], 3);
                $row['3価店舗単価'] = self::number_format($row['仕入先店舗旧売価_3価目'], 3);
                $row['3価単価適用区分'] = $row['仕入先店舗旧単価適用区分_3価目'];
                $row['3価単価適用区分_text'] = !is_null($row['3価単価適用区分']) ? '(' . TankaKubun::getList()[$row['3価単価適用区分']] . ')' : '';
                $row['3価店舗単価_calc'] = self::calcTankaKubun($row['3価本部単価'], $row['3価店舗単価'], $row['3価単価適用区分']);
            } else {
                $row['3価発注単位'] = '';
                $row['3価単価単位'] = '';
                $row['3価発注入数'] = '';
                $row['3価本部単価'] = '';
                $row['3価店舗単価'] = '';
                $row['3価単価適用区分'] = '';
                $row['3価単価適用区分_text'] = '';
                $row['3価店舗単価_calc'] = '';
            }
            if ($useTanka_3 && $useNewTanka) {
                $row['3価新単価開始日_text'] = $row['新単価開始日'];
                $row['3価本部新単価'] = self::number_format($row['仕入先本部新売価_3価目'], 3);
                $row['3価店舗新単価'] = self::number_format($row['仕入先店舗新売価_3価目'], 3);
                $row['3価新単価適用区分'] = $row['仕入先店舗新単価適用区分_3価目'];
                $row['3価新単価適用区分_text'] = !is_null($row['3価新単価適用区分']) ? '(' . TankaKubun::getList()[$row['3価新単価適用区分']] . ')' : '';
                $row['3価店舗新単価_calc'] = self::calcTankaKubun($row['3価本部新単価'], $row['3価店舗新単価'], $row['3価新単価適用区分']);
            } else {
                $row['3価新単価開始日_text'] = '';
                $row['3価本部新単価'] = '';
                $row['3価店舗新単価'] = '';
                $row['3価新単価適用区分'] = '';
                $row['3価新単価適用区分_text'] = '';
                $row['3価店舗新単価_calc'] = '';
            }
        }
        unset($row);

        return $data;
    }

    /**
     * 日付文字列をフォーマットする。
     *
     * @param string|null $date フォーマットする日付文字列
     * @return string フォーマットした結果
     */
    private static function date_format(?string $date): string
    {
        if (is_null($date) || $date === '9999/99/99') {
            return '';
        } else {
            return date_create_immutable($date)->format(DateTimeUtility::DATE);
        }
    }

    /**
     * 数値文字列をフォーマットする。
     *
     * @param string|null $number   フォーマットする数値
     * @param int         $decimals 小数点以下の桁数
     * @return string フォーマットした結果
     */
    private static function number_format(?string $number, int $decimals): string
    {
        if (is_numeric($number)) {
            return number_format((float)$number, $decimals, '.', ',');
        } else {
            return '';
        }
    }

    /**
     * 店舗単価適用区分による店舗単価の計算結果を返す
     *
     * ※floatによる計算の為、ASPと値が変わるリスクがあるが、表示のみなのと修正時間が無いためこのままにする。
     * ※このコードを参考にすることを禁ずる。
     *
     * @param string|null $honbuTanka 本部単価
     * @param string|null $tenpoTanka 店舗単価
     * @param string|null $tankaKubun 単価適用区分
     * @return string 計算結果
     */
    private static function calcTankaKubun(?string $honbuTanka, ?string $tenpoTanka, ?string $tankaKubun): string
    {
        if (is_null($honbuTanka)) {
            return '';
        }
        $honbuTanka = str_replace(',', '', $honbuTanka);
        if (!is_numeric($honbuTanka)) {
            return '';
        }
        if (is_null($tenpoTanka)) {
            return '';
        }
        $tenpoTanka = str_replace(',', '', $tenpoTanka);
        if (!is_numeric($tenpoTanka)) {
            return '';
        }
        if (is_null($tankaKubun)) {
            return '';
        }

        $honbuTanka = (float)$honbuTanka;
        $tenpoTanka = (float)$tenpoTanka;
        switch ($tankaKubun) {
            case TankaKubun::UP_RATE: //UP%
                $result = $honbuTanka + $honbuTanka * $tenpoTanka / 100;
                break;
            case TankaKubun::UP_VALUE: //UP金額
                $result = ($honbuTanka + $tenpoTanka);
                break;
            case TankaKubun::FIX_VALUE: //固定金額
            default:
                $result = $tenpoTanka;
                break;
        }
        return number_format(round($result, 3), 2, '.', ',');
    }


    /**
     * チェックの状態、食材名、大分類、中分類の入力を反映する
     *
     * @param array $requestData 画面からのリクエストデータ
     *
     * @throws AspitDatabaseException
     */
    public function updateWorkTable(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_食材承認一覧] SET
   [処理対象ﾌﾗｸﾞ] = :check
  ,[入力企業食材CD] = :shokuzaiCode
  ,[選択大分類CD] = :daibunruiCode
  ,[選択中分類CD] = :chubunruiCode
 WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [食材ID] = :shokuzaiID
SQL;
        if (array_key_exists('detailCount', $requestData)) {
            $detailCount = (int)$requestData['detailCount'];
            for ($i = 0; $i < $detailCount; $i++) {
                //shokuzaiIDの情報があるレコードを１行ずつ更新する
                $requestData += [
                    'shokuzaiID_' . $i   => 0,
                    'shokuzaiCode_' . $i => '',
                    'daibunrui_' . $i    => 0,
                    'chubunrui_' . $i    => 0,
                    'check_' . $i        => 0,
                ];

                if ($this->notEmpty($requestData['shokuzaiID_' . $i])) {
                    $check = ($requestData['check_' . $i] === '1');
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                    $stmt->bindStrValue('aspitID', $this->getAspitID());
                    $stmt->bindIntValue('shokuzaiID', $requestData['shokuzaiID_' . $i]);
                    $stmt->bindBoolValue('check', $check);
                    $stmt->bindStrValue('shokuzaiCode', $check ? $requestData['shokuzaiCode_' . $i] : '');
                    $stmt->bindIntValue('daibunruiCode', $check ? $requestData['daibunrui_' . $i] : 0);
                    $stmt->bindIntValue('chubunruiCode', $check ? $requestData['chubunrui_' . $i] : 0);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 処理可能なデータの処理対象フラグをすべてたてる
     *
     * @param string $createDateTime [WM_食材承認一覧].[作成日時]
     * @param bool   $isCheckMode    チェック起動
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShoriFlagAll(string $createDateTime, bool $isCheckMode): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_食材承認一覧]
SET
   [処理対象ﾌﾗｸﾞ] = 1
 WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitID
  AND [ステータス] IN (0, 1, 4, 5, 6, 7)
  AND ([引上げ承認対象ﾌﾗｸﾞ] = 1 OR [承認権限ありﾌﾗｸﾞ] = 1)
  AND [処理中ﾌﾗｸﾞ] <> 1
SQL;
        if ($isCheckMode) {
            $sql = str_replace('[ステータス] IN (0, 1, 4, 5, 6, 7)', '[ステータス] = 2', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

    //region [WM_食材承認履歴] の操作関連
    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_食材承認履歴].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableShoninHistory(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.WM_食材承認履歴
 WHERE dbo.WM_食材承認履歴.AspitID = :aspitID
   AND dbo.WM_食材承認履歴.作成日時 = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [WM_食材承認履歴]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_食材承認履歴].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableShoninHistory(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTableShoninHistory($createDateTime);
        //INSERT実行
        $stmt = $this->getStmt_insertWorkTableShoninHistoryByHistoryCriteria($createDateTime, $criteria);
        $rowCount = $stmt->executeSql();

        return $rowCount;
    }

    /**
     * [Z_バッチ実行SQL]への[WM_食材承認履歴]登録SQL登録処理。
     *
     * @param string $createDateTime [WM_食材承認履歴].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWorkTableShoninHistory(string $createDateTime, array $criteria): string
    {
        //事前削除
        $this->deleteWorkTableShoninHistory($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        if ($criteria['searchType'] === '1') {
            //承認履歴
            $stmt = $this->getStmt_insertWorkTableShoninHistoryByHistoryCriteria($createDateTime, $criteria);
        } else {
            //食材承認
            $stmt = $this->getStmt_insertWorkTableShoninHistoryByListCriteria($createDateTime, $criteria);
        }

        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * insertWorkTableShoninHistory()用のステートメントを返却する。
     *
     * @param string $createDateTime 検索条件（画面からのリクエストデータ）
     * @param array  $criteria       [WM_食材承認履歴].[作成日時]
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkTableShoninHistoryByHistoryCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_食材承認履歴]
(
     [作成日時]
    ,[AspitID]
    ,[ID]
    ,[ステータス]
    ,[企業食材CD]
    ,[企業食材名称]
    ,[仕入先食材名称]
    ,[規格]
    ,[承認ID]
    ,[承認日時]
    ,[一次承認ID]
    ,[一次承認日時]
    ,[確認ID]
    ,[確認日時]
    ,[本部旧単価]
    ,[店舗旧単価]
    ,[店舗旧単価適用区分]
    ,[新単価開始日]
    ,[本部新単価]
    ,[店舗新単価]
    ,[店舗新単価適用区分]
    ,[発注入数]
    ,[単価単位名称]
    ,[発注単位名称]
    ,[仕入先変更日時]
    ,[本部旧単価2]
    ,[店舗旧単価2]
    ,[店舗旧単価適用区分2]
    ,[新単価開始日2]
    ,[本部新単価2]
    ,[店舗新単価2]
    ,[店舗新単価適用区分2]
    ,[発注入数2]
    ,[発注単位名称2]
    ,[本部旧単価3]
    ,[店舗旧単価3]
    ,[店舗旧単価適用区分3]
    ,[新単価開始日3]
    ,[本部新単価3]
    ,[店舗新単価3]
    ,[店舗新単価適用区分3]
    ,[発注入数3]
    ,[発注単位名称3]
    ,[更新日時]
    ,[承認ステータス]
    ,[食材承認ﾙｰﾄCD]
    ,[食材承認ﾙｰﾄ名]
    ,[仕入先CD]
    ,[仕入先名称]
    ,[大分類CD]
    ,[大分類名称]
    ,[中分類CD]
    ,[中分類名称]
    ,[取扱開始日]
    ,[取扱終了日]
    ,[備考]
    ,[却下理由]
    ,[差し戻し理由]
    ,[行番号]
    ,[企業CD]
    ,[企業略称]
)
SELECT
     :createDateTime AS [作成日時]
    ,:aspitId AS [AspitID]
    ,[M_業者企業食材_承認履歴].[ID]
    ,[M_業者企業食材_承認履歴].[ステータス]
    ,[M_業者企業食材_承認履歴].[企業食材CD]
    ,[M_業者企業食材_承認履歴].[企業食材名称]
    ,[M_業者企業食材_承認履歴].[業者食材名称] AS [仕入先食材名称]
    ,[M_業者企業食材_承認履歴].[規格]
    ,[M_業者企業食材_承認履歴].[承認ID]
    ,[M_業者企業食材_承認履歴].[承認日時]
    ,[M_業者企業食材_承認履歴].[一次承認ID]
    ,[M_業者企業食材_承認履歴].[一次承認日時]
    ,[M_業者企業食材_承認履歴].[確認ID]
    ,[M_業者企業食材_承認履歴].[確認日時]
    ,[M_業者企業食材_承認履歴].[本部旧単価]
    ,[M_業者企業食材_承認履歴].[店舗旧単価]
    ,[M_業者企業食材_承認履歴].[店舗旧単価適用区分]
    ,[M_業者企業食材_承認履歴].[新単価開始日]
    ,[M_業者企業食材_承認履歴].[本部新単価]
    ,[M_業者企業食材_承認履歴].[店舗新単価]
    ,[M_業者企業食材_承認履歴].[店舗新単価適用区分]
    ,[M_業者企業食材_承認履歴].[発注入数]
    ,企業単価単位.[単位名称] AS [単価単位名称]
    ,企業発注単位.[単位名称] AS [発注単位名称]
    ,[M_業者企業食材_承認履歴].[仕入先変更日時]
    ,[M_業者企業食材_承認履歴].[本部旧単価2]
    ,[M_業者企業食材_承認履歴].[店舗旧単価2]
    ,[M_業者企業食材_承認履歴].[店舗旧単価適用区分2]
    ,[M_業者企業食材_承認履歴].[新単価開始日2]
    ,[M_業者企業食材_承認履歴].[本部新単価2]
    ,[M_業者企業食材_承認履歴].[店舗新単価2]
    ,[M_業者企業食材_承認履歴].[店舗新単価適用区分2]
    ,[M_業者企業食材_承認履歴].[発注入数2]
    ,企業発注単位_２価.[単位名称] AS [発注単位名称2]
    ,[M_業者企業食材_承認履歴].[本部旧単価3]
    ,[M_業者企業食材_承認履歴].[店舗旧単価3]
    ,[M_業者企業食材_承認履歴].[店舗旧単価適用区分3]
    ,[M_業者企業食材_承認履歴].[新単価開始日3]
    ,[M_業者企業食材_承認履歴].[本部新単価3]
    ,[M_業者企業食材_承認履歴].[店舗新単価3]
    ,[M_業者企業食材_承認履歴].[店舗新単価適用区分3]
    ,[M_業者企業食材_承認履歴].[発注入数3]
    ,企業発注単位_３価.[単位名称] AS [発注単位名称3]
    ,[M_業者企業食材_承認履歴].[更新日時]
    ,[M_業者企業食材_承認履歴].[ステータス] AS [承認ステータス]
    ,[M_業者企業食材_承認履歴].[食材承認ﾙｰﾄCD]
    ,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
    ,[M_業者企業食材_承認履歴].[業者CD] AS [仕入先CD]
    ,[M_仕入先].[仕入先名称]
    ,[M_業者企業食材_承認履歴].[大分類CD]
    ,[M_大分類].[大分類名称]
    ,[M_業者企業食材_承認履歴].[中分類CD]
    ,[M_中分類].[中分類名称]
    ,[M_業者企業食材_承認履歴].[取扱開始日]
    ,[M_業者企業食材_承認履歴].[取扱終了日]
    ,[M_業者企業食材_承認履歴].[備考]
    ,[M_業者企業食材_承認履歴].[却下理由]
    ,[M_業者企業食材_承認履歴].[差し戻し理由]
    ,99999 AS 行番号
    ,[M_業者企業食材_承認履歴].[企業CD] AS 企業CD
    ,[M_企業].[企業略称] AS 企業略称
 FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
 LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
   ON [M_業者企業食材].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
  AND [M_業者企業食材].[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
   ON [M_企業食材].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
  AND [M_企業食材].[企業食材CD] = [M_業者企業食材_承認履歴].[企業食材CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
   ON [M_大分類].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
  AND [M_大分類].[大分類CD] = [M_業者企業食材_承認履歴].[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
   ON [M_中分類].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
  AND [M_中分類].[大分類CD] = [M_業者企業食材_承認履歴].[大分類CD]
  AND [M_中分類].[中分類CD] = [M_業者企業食材_承認履歴].[中分類CD]
 LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)
   ON [M_食材承認ルート].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
  AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_業者企業食材_承認履歴].[食材承認ﾙｰﾄCD]
 LEFT JOIN [M_仕入先] WITH(NOLOCK)
   ON [M_仕入先].[仕入先CD] = [M_業者企業食材_承認履歴].[業者CD]
 LEFT JOIN [M_単位]
   AS 企業単価単位 WITH(NOLOCK)
   ON 企業単価単位.[単位CD] = [M_業者企業食材_承認履歴].[単価単位]
 LEFT JOIN [M_単位]
   AS 企業発注単位 WITH(NOLOCK)
   ON 企業発注単位.[単位CD] = [M_業者企業食材_承認履歴].[発注単位]
 LEFT JOIN [M_単位]
   AS 企業発注単位_２価 WITH(NOLOCK)
   ON 企業発注単位_２価.[単位CD] = [M_業者企業食材_承認履歴].[発注単位2]
 LEFT JOIN [M_単位]
   AS 企業発注単位_３価 WITH(NOLOCK)
   ON 企業発注単位_３価.[単位CD] = [M_業者企業食材_承認履歴].[発注単位3]
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON [M_企業].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]

SQL;
        $paramList = [];
        $aspitSession = $this->getAspitSession();

        if ($criteria['fcmode'] === FcMode::SVR && $criteria['kigyo'] === '0') {
            $sql .= <<<PARTS
 WHERE EXISTS (
           SELECT 1
             FROM [M_SVR担当店舗] WITH(NOLOCK)
            WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCode
              AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :userId
              AND [M_SVR担当店舗].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
 )
PARTS;
            $paramList['kigyoCode'] = ['int', $aspitSession->workComCode()];
            $paramList['userId'] = ['str', $aspitSession->logonUserId()];
        } else {
            $sql .= <<<PARTS
 WHERE [M_業者企業食材_承認履歴].[企業CD] = :kigyoCode
PARTS;
            $paramList['kigyoCode'] = ['int', $criteria['fcmode'] === FcMode::SVR ? $criteria['kigyo'] : $aspitSession->workComCode()];
        }

        $paramList['createDateTime'] = ['str', $createDateTime];
        $paramList['aspitId'] = ['str', $aspitSession->aspitId()];

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------
        //・ステータス（履歴）
        if ($criteria['statusHistory'] === '1') {
            //承認済（2,3）
            $approvedStatusList = [
                Tmf420StatusDefine::DB_STATUS_APPROVED,
                Tmf420StatusDefine::DB_STATUS_CHECKED,
            ];
            $sql .= ' AND [M_業者企業食材_承認履歴].[ステータス] IN (' . implode(',', $approvedStatusList) . ')';
        }

        //・食材承認担当
        switch ($criteria['radioShoninUser']) {
            case '1':
                //ログインユーザーが担当する食材のみ
                $sql .= <<<PARTS
   AND ([M_業者企業食材_承認履歴].[食材承認ﾙｰﾄCD] = 0
    OR EXISTS
       (SELECT * FROM [M_食材承認ルート設定]
         INNER JOIN [M_食材承認ルート]
            ON [M_食材承認ルート].[企業CD] = [M_食材承認ルート設定].[企業CD]
           AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_食材承認ルート設定].[食材承認ﾙｰﾄCD]
         INNER JOIN [M_食材承認担当ユーザ関連付け]
            ON [M_食材承認担当ユーザ関連付け].[企業CD] = [M_食材承認ルート設定].[企業CD]
           AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認ルート設定].[食材承認担当CD]
         WHERE [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = :userId
           AND [M_食材承認ルート設定].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
           AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_業者企業食材_承認履歴].[食材承認ﾙｰﾄCD]
       )
   )
PARTS;
                $paramList['userId'] = ['str', $aspitSession->logonUserId()];
                break;
            case '2':
                //選択ユーザー
                $sql .= <<<PARTS
   AND EXISTS
       (SELECT * FROM [M_食材承認ルート設定] WITH(NOLOCK)
         WHERE [M_食材承認ルート設定].[企業CD] = [M_業者企業食材_承認履歴].[企業CD]
           AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_業者企業食材_承認履歴].[食材承認ﾙｰﾄCD]
           AND [M_食材承認ルート設定].[食材承認担当CD] = :shoninUserCode
       )
PARTS;
                $paramList['shoninUserCode'] = ['int', $criteria['selectShoninUser']];
                break;
            default:
                break;
        }

        //・仕入先名
        if (array_key_exists('shiiresaki', $criteria)) {
            if (is_array($criteria['shiiresaki'])) {
                if (!in_array('0', $criteria['shiiresaki'], true)) {
                    $parameterList = [];
                    foreach ($criteria['shiiresaki'] as $key => $shiiresakiCode) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':shiiresakiCode_' . $suffix;
                        $paramList['shiiresakiCode_' . $suffix] = ['int', $shiiresakiCode];
                    }
                    $sql .= ' AND [M_業者企業食材].[業者CD] IN (' . implode(',', $parameterList) . ')';
                }
            }
        }

        //・大分類名
        if ($criteria['daibunrui']) {
            $sql .= ' AND ([M_業者企業食材].[大分類CD] = :daibunruiCode_01 OR [M_企業食材].[大分類CD] = :daibunruiCode_02)';
            $paramList['daibunruiCode_01'] = ['int', $criteria['daibunrui']];
            $paramList['daibunruiCode_02'] = ['int', $criteria['daibunrui']];
        }

        //・中分類名
        if (array_key_exists('chubunrui', $criteria) && $criteria['chubunrui']) {
            $sql .= ' AND ([M_業者企業食材].[中分類CD] = :chubunruiCode_01 OR [M_企業食材].[中分類CD] = :chubunruiCode_02)';
            $paramList['chubunruiCode_01'] = ['int', $criteria['chubunrui']];
            $paramList['chubunruiCode_02'] = ['int', $criteria['chubunrui']];
        }

        //・企業食材コード
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] = :shokuzaiCodeValue';
                    $paramList['shokuzaiCodeValue'] = ['str', $criteria['shokuzaiCodeFrom']];
                }
                break;
            case CodeMethod::MULTIPLE:
                $shokuzaiCodeList = [];
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    foreach ($shokuzaiCodeList as $key => $shokuzaiCode) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':shokuzaiCode_' . $suffix;
                        $paramList['shokuzaiCode_' . $suffix] = ['str', $shokuzaiCode];
                    }
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] LIKE :shokuzaiCodeLike';
                    $paramList['shokuzaiCodeLike'] = ['str', $this->formatToForwardMatch($criteria['shokuzaiCodeFrom'])];
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] >= :shokuzaiCodeFrom';
                    $paramList['shokuzaiCodeFrom'] = ['str', $criteria['shokuzaiCodeFrom']];
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $sql .= ' AND [M_業者企業食材].[企業食材CD] <= :shokuzaiCodeTo';
                    $paramList['shokuzaiCodeTo'] = ['str', $criteria['shokuzaiCodeTo']];
                }
                break;
        }

        //・企業食材名称
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $key => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "([M_業者企業食材].[企業食材名称] like :shokuzaiName_{$suffix}
                                OR [M_業者企業食材].[企業食材ｶﾅ名称] like :shokuzaiKana_{$suffix})";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $paramList['shokuzaiName_' . $suffix] = ['str', $shokuzaiNameLike];
                    $paramList['shokuzaiKana_' . $suffix] = ['str', $shokuzaiNameLike];
                }
            }
            if ($tmpList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //・対象期間
        if ($criteria['dateBaseDateFrom']) {
            $dateTimeFrom = $criteria['dateBaseDateFrom'] . ' 00:00:00';
        } else {
            $dateTimeFrom = '1900/01/01 00:00:00';
        }
        if ($criteria['dateBaseDateTo']) {
            $dateTimeTo = $criteria['dateBaseDateTo'] . ' 23:59:59';
        } else {
            $dateTimeTo = date_create_immutable('today')->format(DateTimeUtility::DATE_TIME);
        }
        $sql .= "   AND [M_業者企業食材_承認履歴].[更新日時] BETWEEN :updateDateTimeFrom AND :updateDateTimeTo";
        $paramList['updateDateTimeFrom'] = ['str', $dateTimeFrom];
        $paramList['updateDateTimeTo'] = ['str', $dateTimeTo];

        //・表示順
        $sortColumns = [];
        switch ($criteria['sequenceHistory']) {
            default:
            case '0':
                //企業食材コード
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[業者CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[業者食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[更新日時] DESC';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                break;
            case '1':
                //大分類
                $sortColumns[] = '[M_業者企業食材_承認履歴].[大分類CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[更新日時] DESC';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                break;
            case '2':
                //大分類／中分類
                $sortColumns[] = '[M_業者企業食材_承認履歴].[大分類CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[中分類CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[更新日時] DESC';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                break;
            case '3':
                //仕入先コード
                $sortColumns[] = '[M_業者企業食材_承認履歴].[業者CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[更新日時] DESC';
                break;
            case '4':
                //承認日時（降順）
                $sortColumns[] = '[M_業者企業食材_承認履歴].[承認日時] DESC';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                break;
            case '5':
                //仕入先コード、企業食材コード）
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[業者CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[更新日時] DESC';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                break;
            case '6':
                //仕入先コード、仕入食材コード
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[業者CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業食材CD]';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[更新日時] DESC';
                $sortColumns[] = '[M_業者企業食材_承認履歴].[企業CD]';
                break;
        }
        $replace = ',ROW_NUMBER() OVER (ORDER BY ' . implode(',', $sortColumns) . ') AS 行番号';
        $sql = str_replace(',99999 AS 行番号', $replace, $sql);

        //プリペアドステートメント（※タイムアウトを60秒に指定）
        $stmt = $this->prepareForBatch($sql, 60);
        foreach ($paramList as $key => list($type, $value)) {
            switch ($type) {
                case 'bool':
                    $stmt->bindBoolValue($key, $value);
                    break;
                case 'int':
                    $stmt->bindIntValue($key, $value);
                    break;
                case 'dec':
                    $stmt->bindDecValue($key, $value);
                    break;
                default:
                    $stmt->bindStrValue($key, $value);
                    break;
            }
        }
        return $stmt;
    }


    /**
     * 食材承認タブ選択時のinsertBatchSql_ForInsertWorkTableShoninHistory()用のステートメントを返却する。
     *
     * [WM_食材承認履歴]ワークテーブルへの登録SQLで、検索条件は食材承認タブのものを用いる。
     *
     * @param string $createDateTime 検索条件（画面からのリクエストデータ）
     * @param array  $criteria       [WM_食材承認履歴].[作成日時]
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkTableShoninHistoryByListCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_食材承認履歴]
(
     [作成日時]
    ,[AspitID]
    ,[ID]
    ,[ステータス]
    ,[企業食材CD]
    ,[企業食材名称]
    ,[仕入先食材名称]
    ,[規格]
    ,[承認ID]
    ,[承認日時]
    ,[一次承認ID]
    ,[一次承認日時]
    ,[確認ID]
    ,[確認日時]
    ,[本部旧単価]
    ,[店舗旧単価]
    ,[店舗旧単価適用区分]
    ,[新単価開始日]
    ,[本部新単価]
    ,[店舗新単価]
    ,[店舗新単価適用区分]
    ,[発注入数]
    ,[単価単位名称]
    ,[発注単位名称]
    ,[仕入先変更日時]
    ,[本部旧単価2]
    ,[店舗旧単価2]
    ,[店舗旧単価適用区分2]
    ,[新単価開始日2]
    ,[本部新単価2]
    ,[店舗新単価2]
    ,[店舗新単価適用区分2]
    ,[発注入数2]
    ,[発注単位名称2]
    ,[本部旧単価3]
    ,[店舗旧単価3]
    ,[店舗旧単価適用区分3]
    ,[新単価開始日3]
    ,[本部新単価3]
    ,[店舗新単価3]
    ,[店舗新単価適用区分3]
    ,[発注入数3]
    ,[発注単位名称3]
    ,[更新日時]
    ,[承認ステータス]
    ,[食材承認ﾙｰﾄCD]
    ,[食材承認ﾙｰﾄ名]
    ,[仕入先CD]
    ,[仕入先名称]
    ,[大分類CD]
    ,[大分類名称]
    ,[中分類CD]
    ,[中分類名称]
    ,[取扱開始日]
    ,[取扱終了日]
    ,[備考]
    ,[却下理由]
    ,[差し戻し理由]
    ,[行番号]
    ,[企業CD]
    ,[企業略称]
)
SELECT
     :createDateTime AS [作成日時]
    ,:aspitId AS [AspitID]
    ,仕入先データ.[食材ID] AS [ID]
    ,仕入先データ.[ステータス]
    ,仕入先データ.[企業食材CD]
    ,仕入先データ.[企業食材名称]
    ,仕入先データ.[業者食材名称] AS 仕入先食材名称
    ,仕入先データ.[規格]
    ,仕入先データ.[承認ID]
    ,仕入先データ.[承認日時]
    ,仕入先データ.[一次承認ID]
    ,仕入先データ.[一次承認日時]
    ,仕入先データ.[確認ID]
    ,仕入先データ.[確認日時]
    ,仕入先データ.業者修正加味_本部旧単価
    ,仕入先データ.業者修正加味_店舗旧単価
    ,仕入先データ.業者修正加味_店舗旧単価適用区分
    ,仕入先データ.業者修正加味_新単価開始日
    ,仕入先データ.業者修正加味_本部新単価
    ,仕入先データ.業者修正加味_店舗新単価
    ,仕入先データ.業者修正加味_店舗新単価適用区分
    ,仕入先データ.業者修正加味_発注入数
    ,企業単価単位.[単位名称] AS 単価単位名称
    ,企業発注単位.[単位名称] AS 発注単位名称
    ,仕入先データ.[仕入先変更日時]
    ,仕入先データ.本部旧売価_２価 AS 本部旧単価2
    ,仕入先データ.店舗旧売価_２価 AS 店舗旧単価2
    ,仕入先データ.店舗旧単価適用区分_２価 AS 店舗旧単価適用区分2
    ,仕入先データ.業者修正加味_新単価開始日 AS 新単価開始日2
    ,仕入先データ.本部新売価_２価 AS 本部新単価2
    ,仕入先データ.店舗新売価_２価 AS 店舗新単価2
    ,仕入先データ.店舗新単価適用区分_２価 AS 店舗新単価適用区分2
    ,仕入先データ.発注入数_２価 AS 発注入数2
    ,企業発注単位_２価.[単位名称] AS 発注単位名称2
    ,仕入先データ.本部旧売価_３価 AS 本部旧単価3
    ,仕入先データ.店舗旧売価_３価 AS 店舗旧単価3
    ,仕入先データ.店舗旧単価適用区分_３価 AS 店舗旧単価適用区分3
    ,仕入先データ.業者修正加味_新単価開始日 AS 新単価開始日3
    ,仕入先データ.本部新売価_３価 AS 本部新単価3
    ,仕入先データ.店舗新売価_３価 AS 店舗新単価3
    ,仕入先データ.店舗新単価適用区分_３価 AS 店舗新単価適用区分3
    ,仕入先データ.発注入数_３価 AS 発注入数3
    ,企業発注単位_３価.[単位名称] AS 発注単位名称3
    ,仕入先データ.[更新日時]
    ,仕入先データ.[ステータス] AS [承認ステータス]
    ,仕入先データ.[食材承認ﾙｰﾄCD]
    ,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
    ,仕入先データ.[業者CD] AS 仕入先CD
    ,[M_仕入先].[仕入先名称]
    ,仕入先データ.[大分類CD]
    ,[M_大分類].[大分類名称]
    ,仕入先データ.[中分類CD]
    ,[M_中分類].[中分類名称]
    ,仕入先データ.業者修正加味_取扱開始日
    ,仕入先データ.業者修正加味_取扱終了日
    ,仕入先データ.[備考]
    ,仕入先データ.[却下理由]
    ,仕入先データ.[差し戻し理由]
    ,99999 AS 行番号
    ,仕入先データ.[企業CD]
    ,仕入先データ.[企業CD]
 FROM
    (SELECT
         [M_業者企業食材].[食材ID]
        ,[M_業者企業食材].[業者CD]
        ,[M_業者企業食材].[業者食材CD]
        ,[M_業者企業食材].[企業CD]
        ,[M_業者企業食材].[企業食材CD]
        ,[M_業者企業食材].[業者食材名称]
        ,[M_業者企業食材].[業者食材ｶﾅ名称]
        ,[M_業者企業食材].[企業食材名称]
        ,[M_業者企業食材].[企業食材ｶﾅ名称]
        ,[M_業者企業食材].[規格]
        ,[M_業者企業食材].[大分類CD]
        ,[M_業者企業食材].[中分類CD]
        ,[M_業者企業食材].[取扱開始日]
        ,[M_業者企業食材].[取扱終了日]
        ,[M_業者企業食材].[業者新単価開始日]
        ,[M_業者企業食材].[業者本部旧売価]
        ,[M_業者企業食材].[業者本部新売価]
        ,[M_業者企業食材].[業者店舗旧売価]
        ,[M_業者企業食材].[業者店舗新売価]
        ,[M_業者企業食材].[業者店舗旧単価適用区分]
        ,[M_業者企業食材].[業者店舗新単価適用区分]
        ,[M_業者企業食材].[新単価開始日]
        ,[M_業者企業食材].[本部旧売価]
        ,[M_業者企業食材].[本部新売価]
        ,[M_業者企業食材].[店舗旧売価]
        ,[M_業者企業食材].[店舗新売価]
        ,[M_業者企業食材].[店舗旧単価適用区分]
        ,[M_業者企業食材].[店舗新単価適用区分]
        ,[M_業者企業食材].[単価単位]
        ,[M_業者企業食材].[発注入数]
        ,[M_業者企業食材].[発注単位]
        ,[M_業者企業食材].[消費税区分]
        ,[M_業者企業食材].[発注区分]
        ,[M_業者企業食材].[物流区分]
        ,[M_業者企業食材].[新二次店開始日]
        ,[M_業者企業食材].[二次店仕入先CD]
        ,[M_業者企業食材].[業者単価単位]
        ,[M_業者企業食材].[業者発注入数]
        ,[M_業者企業食材].[業者発注単位]
        ,[M_業者企業食材].[業者消費税区分]
        ,[M_業者企業食材].[業者発注区分]
        ,[M_業者企業食材].[業者物流区分]
        ,[M_業者企業食材].[業者新二次店開始日]
        ,[M_業者企業食材].[業者二次店仕入先CD]
        ,[M_業者企業食材].[業者相場品区分]
        ,[M_業者企業食材].[相場品区分]
        ,[M_業者企業食材].[登録日付]
        ,[M_業者企業食材].[修正日付]
        ,[M_業者企業食材].[企業反映日付]
        ,[M_業者企業食材].[業者取扱開始日]
        ,[M_業者企業食材].[確認日付]
        ,[M_業者企業食材].[小数発注]
        ,[M_業者企業食材].[業者小数発注]
        ,[M_業者企業食材].[備考]
        ,[M_業者企業食材].[業者備考]
        ,[M_業者企業食材].[食材承認ﾙｰﾄCD]
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者本部旧売価]
         ELSE [M_業者企業食材].[本部旧売価]
         END AS 業者修正加味_本部旧単価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者店舗旧売価]
         ELSE [M_業者企業食材].[店舗旧売価]
         END AS 業者修正加味_店舗旧単価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者店舗旧単価適用区分]
         ELSE [M_業者企業食材].[店舗旧単価適用区分]
         END AS 業者修正加味_店舗旧単価適用区分
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者新単価開始日]
         ELSE [M_業者企業食材].[新単価開始日]
         END AS 業者修正加味_新単価開始日
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者本部新売価]
         ELSE [M_業者企業食材].[本部新売価]
         END AS 業者修正加味_本部新単価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者店舗新売価]
         ELSE [M_業者企業食材].[店舗新売価]
         END AS 業者修正加味_店舗新単価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者店舗新単価適用区分]
         ELSE [M_業者企業食材].[店舗新単価適用区分]
         END AS 業者修正加味_店舗新単価適用区分
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者発注入数]
         ELSE [M_業者企業食材].[発注入数]
         END AS 業者修正加味_発注入数
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者単価単位]
         ELSE [M_業者企業食材].[単価単位]
         END AS 業者修正加味_単価単位
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者発注単位]
         ELSE [M_業者企業食材].[発注単位]
         END AS 業者修正加味_発注単位
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者取扱開始日]
         ELSE [M_業者企業食材].[取扱開始日]
         END AS 業者修正加味_取扱開始日
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN [M_業者企業食材].[業者取扱終了日]
         ELSE [M_業者企業食材].[取扱終了日]
         END AS 業者修正加味_取扱終了日
        ,承認履歴.[ID]
        ,CASE WHEN 承認履歴.[ステータス] IS NULL
         THEN
            (CASE WHEN [M_業者企業食材].[企業反映日付] IS NULL
             THEN 0
             ELSE
                (CASE WHEN ISNULL([M_業者企業食材].[修正日付],[M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
                 THEN 1
                 ELSE
                    (CASE WHEN [M_業者企業食材].[確認日付] IS NOT NULL AND  [M_業者企業食材].[確認日付] > [M_業者企業食材].[企業反映日付]
                     THEN 3
                     ELSE 2
                     END
                    )
                 END
                )
             END
            )
         ELSE 承認履歴.[ステータス]
         END AS ステータス
        ,承認履歴.[仕入先変更日時]
        ,承認履歴.[承認ID]
        ,承認履歴.[承認日時]
        ,承認履歴.[却下理由]
        ,承認履歴.[確認ID]
        ,承認履歴.[確認日時]
        ,承認履歴.[更新日時]
        ,承認履歴.[一次承認ID]
        ,承認履歴.[一次承認日時]
        ,承認履歴.[差し戻し理由]
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者本部旧売価]
         ELSE 業者企業食材_２価.[本部旧売価]
         END AS 本部旧売価_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者店舗旧売価]
         ELSE 業者企業食材_２価.[店舗旧売価]
         END AS 店舗旧売価_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者店舗旧単価適用区分]
         ELSE 業者企業食材_２価.[店舗旧単価適用区分]
         END AS 店舗旧単価適用区分_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者本部新売価]
         ELSE 業者企業食材_２価.[本部新売価]
         END AS 本部新売価_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者店舗新売価]
         ELSE 業者企業食材_２価.[店舗新売価]
         END AS 店舗新売価_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者店舗新単価適用区分]
         ELSE 業者企業食材_２価.[店舗新単価適用区分]
         END AS 店舗新単価適用区分_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者発注入数]
         ELSE 業者企業食材_２価.[発注入数]
         END AS 発注入数_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_２価.[業者発注単位]
         ELSE 業者企業食材_２価.[発注単位]
         END AS 発注単位_２価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者本部旧売価]
         ELSE 業者企業食材_３価.[本部旧売価]
         END AS 本部旧売価_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者店舗旧売価]
         ELSE 業者企業食材_３価.[店舗旧売価]
         END AS 店舗旧売価_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者店舗旧単価適用区分]
         ELSE 業者企業食材_３価.[店舗旧単価適用区分]
         END AS 店舗旧単価適用区分_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者本部新売価]
         ELSE 業者企業食材_３価.[本部新売価]
         END AS 本部新売価_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者店舗新売価]
         ELSE 業者企業食材_３価.[店舗新売価]
         END AS 店舗新売価_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者店舗新単価適用区分]
         ELSE 業者企業食材_３価.[店舗新単価適用区分]
         END AS 店舗新単価適用区分_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者発注入数]
         ELSE 業者企業食材_３価.[発注入数]
         END AS 発注入数_３価
        ,CASE WHEN ISNULL([M_業者企業食材].[修正日付], [M_業者企業食材].[登録日付]) > [M_業者企業食材].[企業反映日付]
         THEN 業者企業食材_３価.[業者発注単位]
         ELSE 業者企業食材_３価.[発注単位]
         END AS 発注単位_３価
     FROM [M_業者企業食材] WITH(NOLOCK)
     LEFT JOIN
    (SELECT * FROM [M_業者企業食材_承認履歴] WITH(NOLOCK)
      WHERE NOT EXISTS
        (SELECT * FROM [M_業者企業食材_承認履歴] AS TMP WITH(NOLOCK)
          WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
            AND TMP.[更新日時] > [M_業者企業食材_承認履歴].[更新日時]
        )
    ) AS 承認履歴
      ON 承認履歴.[食材ID] = [M_業者企業食材].[食材ID]
   INNER JOIN [M_企業仕入先] WITH(NOLOCK)
      ON [M_企業仕入先].[企業CD] = [M_業者企業食材].[企業CD]
     AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
    LEFT JOIN [M_業者企業食材_単価]
      AS 業者企業食材_２価 WITH(NOLOCK)
      ON 業者企業食材_２価.[食材ID] = [M_業者企業食材].[食材ID]
     AND 業者企業食材_２価.[食材ID枝番] = 2
    LEFT JOIN [M_業者企業食材_単価]
      AS 業者企業食材_３価 WITH(NOLOCK)
      ON 業者企業食材_３価.[食材ID] = [M_業者企業食材].[食材ID]
     AND 業者企業食材_３価.[食材ID枝番] = 3
    ) AS 仕入先データ
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
   ON [M_企業食材].[企業CD] = 仕入先データ.[企業CD]
  AND [M_企業食材].[企業食材CD] = 仕入先データ.[企業食材CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
   ON [M_大分類].[企業CD] = 仕入先データ.[企業CD]
  AND [M_大分類].[大分類CD] = 仕入先データ.[大分類CD]
 LEFT JOIN [M_中分類] WITH(NOLOCK)
   ON [M_中分類].[企業CD] = 仕入先データ.[企業CD]
  AND [M_中分類].[大分類CD] = 仕入先データ.[大分類CD]
  AND [M_中分類].[中分類CD] = 仕入先データ.[中分類CD]
 LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)
   ON [M_食材承認ルート].[企業CD] = 仕入先データ.[企業CD]
  AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = 仕入先データ.[食材承認ﾙｰﾄCD]
 LEFT JOIN [M_業者企業食材_承認履歴] WITH(NOLOCK)
   ON [M_業者企業食材_承認履歴].[食材ID] = 仕入先データ.[食材ID]
  AND [M_業者企業食材_承認履歴].[ステータス] IN (8,9)
  AND [M_業者企業食材_承認履歴].[ID] =
      (SELECT MAX(ID) AS MAX_ID
         FROM [M_業者企業食材_承認履歴]
           AS TMP WITH(NOLOCK)
        WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]
      )
 LEFT JOIN [M_業者企業食材_処理中] WITH(NOLOCK)
   ON [M_業者企業食材_処理中].[食材ID] = 仕入先データ.[食材ID]
 LEFT JOIN [M_仕入先] WITH(NOLOCK)
   ON [M_仕入先].[仕入先CD] = 仕入先データ.[業者CD]
 LEFT JOIN [M_単位]
   AS 企業単価単位 WITH(NOLOCK)
   ON 企業単価単位.[単位CD] = 仕入先データ.業者修正加味_単価単位
 LEFT JOIN [M_単位]
   AS 企業発注単位 WITH(NOLOCK)
   ON 企業発注単位.[単位CD] = 仕入先データ.業者修正加味_発注単位
 LEFT JOIN [M_単位]
   AS 企業発注単位_２価 WITH(NOLOCK)
   ON 企業発注単位_２価.[単位CD] = 仕入先データ.発注単位_２価
 LEFT JOIN [M_単位]
   AS 企業発注単位_３価 WITH(NOLOCK)
   ON 企業発注単位_３価.[単位CD] = 仕入先データ.発注単位_３価
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON [M_企業].[企業CD] = 仕入先データ.[企業CD]
 WHERE ISNULL(仕入先データ.[修正日付], 仕入先データ.[登録日付]) <= :currentDateTime

SQL;
        $paramList = [];
        $aspitSession = $this->getAspitSession();

        $paramList['createDateTime'] = ['str', $createDateTime];
        $paramList['aspitId'] = ['str', $aspitSession->aspitId()];
        $paramList['currentDateTime'] = ['str', $createDateTime];

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        if ($criteria['fcmode'] === FcMode::SVR && $criteria['kigyo'] === '0') {
            $sql .= <<<PARTS
 AND EXISTS (
           SELECT 1
             FROM [M_SVR担当店舗] WITH(NOLOCK)
            WHERE [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :kigyoCode
              AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :userId_1
              AND [M_SVR担当店舗].[企業CD] = 仕入先データ.[企業CD]
 )
PARTS;
            $paramList['kigyoCode'] = ['int', $aspitSession->workComCode()];
            $paramList['userId_1'] = ['str', $aspitSession->logonUserId()];
        } else {
            $sql .= <<<PARTS
 AND 仕入先データ.[企業CD] = :kigyoCode
PARTS;
            $paramList['kigyoCode'] = ['int', $criteria['fcmode'] === FcMode::SVR ? $criteria['kigyo'] : $aspitSession->workComCode()];
        }


        //・ステータス＆対象期間
        if ($criteria['dateBaseDateFrom']) {
            $dateTimeFrom = $criteria['dateBaseDateFrom'] . ' 00:00:00';
        } else {
            $dateTimeFrom = '1900/01/01 00:00:00';
        }
        if ($criteria['dateBaseDateTo']) {
            $dateTimeTo = $criteria['dateBaseDateTo'] . ' 23:59:59';
        } else {
            $dateTimeTo = date_create_immutable('today')->format(DateTimeUtility::DATE_TIME);
        }

        $conditionList = [];
        if (array_key_exists('status', $criteria)) {
            //食材承認ルート設定使用段階＜２の場合－＞ラジオボタン
            if ($criteria['status'] === Tmf420StatusDefine::CONDITION_STATUS_ALL) {
                //全件
            } elseif ($criteria['status'] === Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_BOTH) {
                //未承認（新規／更新）
                $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_INSERT;
                $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_UPDATE;
            } else {
                $conditionList[] = $criteria['status'];
            }
        } else {
            //食材承認ルート設定使用段階＝２の場合－＞チェックボックス
            $isAll = false;
            if ($criteria['isYet'] && $criteria['isAlready'] && $criteria['isShoninAndNotChecked'] && $criteria['isRemand'] && $criteria['isReject'] && $criteria['isShoninAndChecked']) {
                //食材承認確認機能_使用有無＞０時の全選択時
                $isAll = true;
            }
            if ($criteria['isYet'] && $criteria['isAlready'] && $criteria['isShonin'] && $criteria['isRemand'] && $criteria['isReject']) {
                //食材承認確認機能_使用有無＝０時の全選択時
                $isAll = true;
            }
            if (!$isAll) {
                if ($criteria['isYet']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_INSERT;
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_UPDATE;
                }
                if ($criteria['isAlready']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_1ST_UPDATE;
                }
                if ($criteria['isShoninAndNotChecked']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED;
                }
                if ($criteria['isShonin']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED;
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_CHECKED;
                }
                if ($criteria['isRemand']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_REMANDED;
                }
                if ($criteria['isReject']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_REJECTED;
                }
                if ($criteria['isShoninAndChecked']) {
                    $conditionList[] = Tmf420StatusDefine::CONDITION_STATUS_CHECKED;
                }
            }
        }
        if ($conditionList) {
            $conditionList = array_unique($conditionList);
            $sqlPartsList = [];
            $statusList = [];
            foreach ($conditionList as $condition) {
                switch ($condition) {
                    case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_INSERT:
                        //未承認（新規のみ）
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_UNAPPROVED_INSERT;
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_UPDATE:
                        //未承認（更新のみ）
                        $sqlParts = '仕入先データ.[ステータス] = ' . Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE;
                        $sqlParts .= ' AND ISNULL([M_業者企業食材_承認履歴].[ステータス], 0) <> 9';
                        if ($criteria['onlyEndDateUpdate']) {
                            if ($criteria['expectEndDateUpdate']) {
                                //両方チェック時は条件追加無し
                            } else {
                                //取扱終了日の更新のみ
                                $sqlParts .= <<<PARTS
 AND 仕入先データ.[相場品区分] = 仕入先データ.[業者相場品区分]
 AND 仕入先データ.[新単価開始日] = 仕入先データ.[業者新単価開始日]
 AND 仕入先データ.[本部旧売価] = 仕入先データ.[業者本部旧売価]
 AND 仕入先データ.[本部新売価] = 仕入先データ.[業者本部新売価]
 AND 仕入先データ.[店舗旧売価] = 仕入先データ.[業者店舗旧売価]
 AND 仕入先データ.[店舗新売価] = 仕入先データ.[業者店舗新売価]
 AND 仕入先データ.[店舗旧単価適用区分] = 仕入先データ.[業者店舗旧単価適用区分]
 AND 仕入先データ.[店舗新単価適用区分] = 仕入先データ.[業者店舗新単価適用区分]
 AND 仕入先データ.[単価単位] = 仕入先データ.[業者単価単位]
 AND 仕入先データ.[発注入数] = 仕入先データ.[業者発注入数]
 AND 仕入先データ.[発注単位] = 仕入先データ.[業者発注単位]
 AND 仕入先データ.[消費税区分] = 仕入先データ.[業者消費税区分]
 AND 仕入先データ.[発注区分] = 仕入先データ.[業者発注区分]
 AND 仕入先データ.[物流区分] = 仕入先データ.[業者物流区分]
 AND 仕入先データ.[新二次店開始日] = 仕入先データ.[業者新二次店開始日]
 AND 仕入先データ.[二次店仕入先CD] = 仕入先データ.[業者二次店仕入先CD]
 AND 仕入先データ.[小数発注] = 仕入先データ.[業者小数発注]
 AND 仕入先データ.[備考] = 仕入先データ.[業者備考]
 AND 仕入先データ.[取扱開始日] = 仕入先データ.[業者取扱開始日]
PARTS;
                            }
                        } else {
                            if ($criteria['expectEndDateUpdate']) {
                                //取扱終了日の更新を除く
                                $sqlParts .= <<<PARTS
 AND (仕入先データ.[相場品区分] <> 仕入先データ.[業者相場品区分]
   OR 仕入先データ.[新単価開始日] <> 仕入先データ.[業者新単価開始日]
   OR 仕入先データ.[本部旧売価] <> 仕入先データ.[業者本部旧売価]
   OR 仕入先データ.[本部新売価] <> 仕入先データ.[業者本部新売価]
   OR 仕入先データ.[店舗旧売価] <> 仕入先データ.[業者店舗旧売価]
   OR 仕入先データ.[店舗新売価] <> 仕入先データ.[業者店舗新売価]
   OR 仕入先データ.[店舗旧単価適用区分] <> 仕入先データ.[業者店舗旧単価適用区分]
   OR 仕入先データ.[店舗新単価適用区分] <> 仕入先データ.[業者店舗新単価適用区分]
   OR 仕入先データ.[単価単位] <> 仕入先データ.[業者単価単位]
   OR 仕入先データ.[発注入数] <> 仕入先データ.[業者発注入数]
   OR 仕入先データ.[発注単位] <> 仕入先データ.[業者発注単位]
   OR 仕入先データ.[消費税区分] <> 仕入先データ.[業者消費税区分]
   OR 仕入先データ.[発注区分] <> 仕入先データ.[業者発注区分]
   OR 仕入先データ.[物流区分] <> 仕入先データ.[業者物流区分]
   OR 仕入先データ.[新二次店開始日] <> 仕入先データ.[業者新二次店開始日]
   OR 仕入先データ.[二次店仕入先CD] <> 仕入先データ.[業者二次店仕入先CD]
   OR 仕入先データ.[小数発注] <> 仕入先データ.[業者小数発注]
   OR 仕入先データ.[備考] <> 仕入先データ.[業者備考]
   OR 仕入先データ.[取扱開始日] <> 仕入先データ.[業者取扱開始日]
 )
PARTS;
                            }
                        }
                        $sqlPartsList[] = "({$sqlParts})";
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED:
                        //未チェック
                        $STATUS_APPROVED = Tmf420StatusDefine::DB_STATUS_APPROVED;
                        $sqlParts = <<<PARTS
     仕入先データ.[ステータス] = {$STATUS_APPROVED}
 AND (仕入先データ.[確認日付] IS NULL OR 仕入先データ.[確認日付] < 仕入先データ.[企業反映日付])
 AND 仕入先データ.[企業反映日付] BETWEEN :dateTimeFrom_41 AND :dateTimeTo_41
PARTS;
                        $sqlPartsList[] = "({$sqlParts})";
                        $paramList['dateTimeFrom_41'] = ['str', $dateTimeFrom];
                        $paramList['dateTimeTo_41'] = ['str', $dateTimeTo];
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_CHECKED:
                        //チェック済
                        $STATUS_CHECKED = Tmf420StatusDefine::DB_STATUS_CHECKED;
                        $sqlParts = <<<PARTS
     仕入先データ.[ステータス] = {$STATUS_CHECKED}
 AND 仕入先データ.[確認日付] IS NOT NULL
 AND 仕入先データ.[確認日付] > 仕入先データ.[企業反映日付]
 AND 仕入先データ.[確認日付] BETWEEN :dateTimeFrom_51 AND :dateTimeTo_51
PARTS;
                        $sqlPartsList[] = "({$sqlParts})";
                        $paramList['dateTimeFrom_51'] = ['str', $dateTimeFrom];
                        $paramList['dateTimeTo_51'] = ['str', $dateTimeTo];
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_APPROVED:
                        //承認済
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_APPROVED;
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_1ST_UPDATE:
                        //一次承認
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_INSERT;
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_UPDATE;
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_REMANDED:
                        //差し戻し
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_REMANDED_INSERT;
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_REMANDED_UPDATE;
                        break;
                    case Tmf420StatusDefine::CONDITION_STATUS_REJECTED:
                        //却下
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_REJECTED_INSERT;
                        $statusList[] = Tmf420StatusDefine::DB_STATUS_REJECTED_UPDATE;
                        break;
                }
            }
            if ($statusList) {
                $statusJoined = implode(',', $statusList);
                $sqlParts = <<<PARTS
 仕入先データ.[ステータス] IN ({$statusJoined})
 AND (CASE WHEN 仕入先データ.[修正日付] <= 仕入先データ.[登録日付]
      THEN 仕入先データ.[修正日付]
      ELSE 仕入先データ.[登録日付]
      END) BETWEEN :dateTimeFrom_01 AND :dateTimeTo_01
PARTS;
                $sqlPartsList[] = "({$sqlParts})";
                $paramList['dateTimeFrom_01'] = ['str', $dateTimeFrom];
                $paramList['dateTimeTo_01'] = ['str', $dateTimeTo];
            }
            if ($sqlPartsList) {
                $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
            }
        } else {
            //全件
            $sql .= <<<PARTS
 AND (仕入先データ.[企業反映日付] BETWEEN :dateTimeFrom_01 AND :dateTimeTo_01
   OR 仕入先データ.[確認日付] BETWEEN :dateTimeFrom_02 AND :dateTimeTo_02
   OR 仕入先データ.[修正日付] BETWEEN :dateTimeFrom_03 AND :dateTimeTo_03
   OR 仕入先データ.[登録日付] BETWEEN :dateTimeFrom_04 AND :dateTimeTo_04
 )
PARTS;
            $paramList['dateTimeFrom_01'] = ['str', $dateTimeFrom];
            $paramList['dateTimeFrom_02'] = ['str', $dateTimeFrom];
            $paramList['dateTimeFrom_03'] = ['str', $dateTimeFrom];
            $paramList['dateTimeFrom_04'] = ['str', $dateTimeFrom];
            $paramList['dateTimeTo_01'] = ['str', $dateTimeTo];
            $paramList['dateTimeTo_02'] = ['str', $dateTimeTo];
            $paramList['dateTimeTo_03'] = ['str', $dateTimeTo];
            $paramList['dateTimeTo_04'] = ['str', $dateTimeTo];
        }


        //・未承認（新規／更新）
        if (array_key_exists('notShonin', $criteria)) {
            switch ($criteria['notShonin']) {
                case '1':
                    //新規のみ（0,4,6,8）
                    $unapprovedStatusList = [
                        Tmf420StatusDefine::DB_STATUS_UNAPPROVED_INSERT,
                        Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_INSERT,
                        Tmf420StatusDefine::DB_STATUS_REMANDED_INSERT,
                        Tmf420StatusDefine::DB_STATUS_REJECTED_INSERT,
                    ];
                    $sql .= ' AND 仕入先データ.[ステータス] IN (' . implode(',', $unapprovedStatusList) . ')';
                    break;
                case '2':
                    //更新のみ（1,5,7,9）
                    $unapprovedStatusList = [
                        Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE,
                        Tmf420StatusDefine::DB_STATUS_APPROVED_1ST_UPDATE,
                        Tmf420StatusDefine::DB_STATUS_REMANDED_UPDATE,
                        Tmf420StatusDefine::DB_STATUS_REJECTED_UPDATE,
                    ];
                    $sql .= ' AND 仕入先データ.[ステータス] IN (' . implode(',', $unapprovedStatusList) . ')';
                    break;
                default:
                    //新規・更新
                    break;
            }
        }

        //・食材承認担当
        switch ($criteria['radioShoninUser']) {
            case '1':
                //ログインユーザーが担当する食材のみ
                $sql .= <<<PARTS
   AND (仕入先データ.[食材承認ﾙｰﾄCD] = 0
    OR EXISTS
       (SELECT * FROM [M_食材承認ルート設定]
         INNER JOIN [M_食材承認ルート]
            ON [M_食材承認ルート].[企業CD] = [M_食材承認ルート設定].[企業CD]
           AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_食材承認ルート設定].[食材承認ﾙｰﾄCD]
         INNER JOIN [M_食材承認担当ユーザ関連付け]
            ON [M_食材承認担当ユーザ関連付け].[企業CD] = [M_食材承認ルート設定].[企業CD]
           AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認ルート設定].[食材承認担当CD]
         WHERE [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = :userId_2
           AND [M_食材承認ルート設定].[企業CD] = 仕入先データ.[企業CD]
           AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = 仕入先データ.[食材承認ﾙｰﾄCD]
       )
   )
PARTS;
                $paramList['userId_2'] = ['str', $aspitSession->logonUserId()];
                break;
            case '2':
                //選択ユーザー
                $sql .= <<<PARTS
   AND EXISTS
       (SELECT * FROM [M_食材承認ルート設定] WITH(NOLOCK)
         WHERE [M_食材承認ルート設定].[企業CD] = 仕入先データ.[企業CD]
           AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = 仕入先データ.[食材承認ﾙｰﾄCD]
           AND [M_食材承認ルート設定].[食材承認担当CD] = :shoninUserCode
       )
PARTS;
                $paramList['shoninUserCode'] = ['int', $criteria['selectShoninUser']];
                break;
            default:
                break;
        }

        //・仕入先名
        if (array_key_exists('shiiresaki', $criteria)) {
            if (is_array($criteria['shiiresaki'])) {
                if (!in_array('0', $criteria['shiiresaki'], true)) {
                    $parameterList = [];
                    foreach ($criteria['shiiresaki'] as $key => $shiiresakiCode) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':shiiresakiCode_' . $suffix;
                        $paramList['shiiresakiCode_' . $suffix] = ['int', $shiiresakiCode];
                    }
                    $sql .= ' AND 仕入先データ.[業者CD] IN (' . implode(',', $parameterList) . ')';
                }
            }
        }

        //・大分類名
        if ($criteria['daibunrui']) {
            $sql .= ' AND (仕入先データ.[大分類CD] = :daibunruiCode_01 OR [M_企業食材].[大分類CD] = :daibunruiCode_02)';
            $paramList['daibunruiCode_01'] = ['int', $criteria['daibunrui']];
            $paramList['daibunruiCode_02'] = ['int', $criteria['daibunrui']];
        }

        //・中分類名
        if (array_key_exists('chubunrui', $criteria) && $criteria['chubunrui']) {
            $sql .= ' AND (仕入先データ.[中分類CD] = :chubunruiCode_01 OR [M_企業食材].[中分類CD] = :chubunruiCode_02)';
            $paramList['chubunruiCode_01'] = ['int', $criteria['chubunrui']];
            $paramList['chubunruiCode_02'] = ['int', $criteria['chubunrui']];
        }

        //・企業食材コード
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND 仕入先データ.[企業食材CD] = :shokuzaiCodeValue';
                    $paramList['shokuzaiCodeValue'] = ['str', $criteria['shokuzaiCodeFrom']];
                }
                break;
            case CodeMethod::MULTIPLE:
                $shokuzaiCodeList = [];
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    foreach ($shokuzaiCodeList as $key => $shokuzaiCode) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':shokuzaiCode_' . $suffix;
                        $paramList['shokuzaiCode_' . $suffix] = ['str', $shokuzaiCode];
                    }
                    $sql .= ' AND 仕入先データ.[企業食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND 仕入先データ.[企業食材CD] LIKE :shokuzaiCodeLike';
                    $paramList['shokuzaiCodeLike'] = ['str', $this->formatToForwardMatch($criteria['shokuzaiCodeFrom'])];
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $sql .= ' AND 仕入先データ.[企業食材CD] >= :shokuzaiCodeFrom';
                    $paramList['shokuzaiCodeFrom'] = ['str', $criteria['shokuzaiCodeFrom']];
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $sql .= ' AND 仕入先データ.[企業食材CD] <= :shokuzaiCodeTo';
                    $paramList['shokuzaiCodeTo'] = ['str', $criteria['shokuzaiCodeTo']];
                }
                break;
        }

        //・企業食材名称
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
            $tmpList = [];
            foreach ($shokuzaiNameList as $key => $value) {
                if ($this->notEmpty($value)) {
                    $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                    $tmpList[] = "(仕入先データ.[企業食材名称] like :shokuzaiName_{$suffix}
                                OR 仕入先データ.[企業食材ｶﾅ名称] like :shokuzaiKana_{$suffix})";
                    $shokuzaiNameLike = $this->formatToFuzzySearch($value);
                    $paramList['shokuzaiName_' . $suffix] = ['str', $shokuzaiNameLike];
                    $paramList['shokuzaiKana_' . $suffix] = ['str', $shokuzaiNameLike];
                }
            }
            if ($tmpList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $tmpList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $tmpList) . ')';
                }
            }
        }

        //・表示順
        $sortColumns = [];
        $sortColumns[] = '(CASE WHEN [M_業者企業食材_処理中].[食材ID] IS NULL THEN 0 ELSE 1 END)';
        switch ($criteria['sequence']) {
            default:
            case 0:
                //企業食材コード
                $sortColumns[] = '仕入先データ.[企業食材CD]';
                $sortColumns[] = '仕入先データ.[業者CD]';
                $sortColumns[] = '仕入先データ.[業者食材CD]';
                $sortColumns[] = '仕入先データ.[企業CD]';
                break;
            case 1:
                //大分類
                $sortColumns[] = '仕入先データ.[大分類CD]';
                $sortColumns[] = '仕入先データ.[企業食材CD]';
                $sortColumns[] = '仕入先データ.[業者CD]';
                $sortColumns[] = '仕入先データ.[業者食材CD]';
                $sortColumns[] = '仕入先データ.[企業CD]';
                break;
            case 2:
                //大分類／中分類
                $sortColumns[] = '仕入先データ.[大分類CD]';
                $sortColumns[] = '仕入先データ.[中分類CD]';
                $sortColumns[] = '仕入先データ.[企業食材CD]';
                $sortColumns[] = '仕入先データ.[業者CD]';
                $sortColumns[] = '仕入先データ.[業者食材CD]';
                $sortColumns[] = '仕入先データ.[企業CD]';
                break;
            case 3:
                //仕入先コード
                $sortColumns[] = '仕入先データ.[業者CD]';
                $sortColumns[] = '仕入先データ.[企業食材CD]';
                $sortColumns[] = '仕入先データ.[業者食材CD]';
                break;
            case 5:
                //仕入先コード、企業食材コード
                $sortColumns[] = '仕入先データ.[企業CD]';
                $sortColumns[] = '仕入先データ.[業者CD]';
                $sortColumns[] = '仕入先データ.[企業食材CD]';
                $sortColumns[] = '仕入先データ.[業者食材CD]';
                $sortColumns[] = '仕入先データ.[企業CD]';
                break;
            case 6:
                //仕入先コード、仕入食材コード
                $sortColumns[] = '仕入先データ.[企業CD]';
                $sortColumns[] = '仕入先データ.[業者CD]';
                $sortColumns[] = '仕入先データ.[業者食材CD]';
                $sortColumns[] = '仕入先データ.[企業食材CD]';
                $sortColumns[] = '仕入先データ.[企業CD]';
                break;
        }
        $replace = ',ROW_NUMBER() OVER (ORDER BY ' . implode(',', $sortColumns) . ') AS 行番号';
        $sql = str_replace(',99999 AS 行番号', $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        foreach ($paramList as $key => list($type, $value)) {
            switch ($type) {
                case 'bool':
                    $stmt->bindBoolValue($key, $value);
                    break;
                case 'int':
                    $stmt->bindIntValue($key, $value);
                    break;
                case 'dec':
                    $stmt->bindDecValue($key, $value);
                    break;
                default:
                    $stmt->bindStrValue($key, $value);
                    break;
            }
        }
        return $stmt;

    }

    /**
     * [WM_食材承認履歴]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_食材承認履歴].[作成日時]
     * @param PagingItem $pagingData     ページネーションアイテム
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisaiHistory(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_食材承認履歴] WITH(NOLOCK)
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
        } else if ($pagingData->total > Tmf420Controller::SEARCH_RESULT_LIMIT) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [ID]
,[ステータス]
,[企業食材CD]
,[企業食材名称]
,[仕入先食材名称]
,[規格]
,[承認ID]
,[承認日時]
,[一次承認ID]
,[一次承認日時]
,[確認ID]
,[確認日時]
,[本部旧単価]
,[店舗旧単価]
,[店舗旧単価適用区分]
,[新単価開始日]
,[本部新単価]
,[店舗新単価]
,[店舗新単価適用区分]
,[発注入数]
,[単価単位名称]
,[発注単位名称]
,[仕入先変更日時]
,[本部旧単価2]
,[店舗旧単価2]
,[店舗旧単価適用区分2]
,[新単価開始日2]
,[本部新単価2]
,[店舗新単価2]
,[店舗新単価適用区分2]
,[発注入数2]
,[発注単位名称2]
,[本部旧単価3]
,[店舗旧単価3]
,[店舗旧単価適用区分3]
,[新単価開始日3]
,[本部新単価3]
,[店舗新単価3]
,[店舗新単価適用区分3]
,[発注入数3]
,[発注単位名称3]
,[更新日時]
,[承認ステータス]
,[食材承認ﾙｰﾄCD]
,[食材承認ﾙｰﾄ名]
,[仕入先CD]
,[仕入先名称]
,[大分類CD]
,[大分類名称]
,[中分類CD]
,[中分類名称]
,[取扱開始日]
,[取扱終了日]
,[備考]
,[却下理由]
,[差し戻し理由]
,[行番号]
,[企業CD]
,[企業略称]
  FROM [WM_食材承認履歴] WITH(NOLOCK)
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
        $pagingData->data = $stmt->selectArrayData();
        return $pagingData;

    }
    //endregion

    //region 食の安心情報ｻｰﾋﾞｽ使用区分＞0 の場合の処理
    /**
     * FDB系項目の設定処理
     *
     * ※FDB系項目は画面遷移用にしか使用しないため、
     *   selectSearchMeisaiShoninList()のタイミングで必要なだけ順次ワークを更新する
     *
     * @param string     $createDateTime [WM_食材承認一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbColumns(string $createDateTime, PagingItem $pagingData)
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [作成日時]
,[AspitID]
,[企業CD]
,[仕入先CD]
,[仕入先食材CD]
,[食材ID]
FROM [WM_食材承認一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
   AND [FDBチェック済フラグ] = 0
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $list = $stmt->selectArrayData();

        foreach ($list as $data) {
            // 食の安心情報を取得
            $fdbData = $this->selectFDBData($data);
            if ($fdbData) {
                // 非公開フラグを取得する
                $fdbData += $this->selectCloseFlag($fdbData);
                // ワークテーブルに保存
                $this->updateFDBData($fdbData, $data);
            } else {
                $this->updateFDBCheck($data);
            }
        }
    }

    /**
     * 食の安心情報の取得
     *
     * ※[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] > 0の場合にのみ呼び出される想定
     *
     * @param array $data [WM_食材承認一覧]のレコードデータ
     * @return array 食の安心情報データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFDBData(array $data): array
    {
        $sql = '';
        for ($i = 1; $i <= 5; $i++) {
            //SQL構築
            if ($i === 1) {
                $parts = /** @lang text */
                    <<<SQL
SELECT
  [FDB商品関連].[企業CD] AS FDB業者CD
SQL;
            } else {
                $parts = /** @lang text */
                    <<<SQL
SELECT
  [FDB商品関連].[業者CD] AS FDB業者CD
SQL;
            }

            $parts .= /** @lang text */
                <<<SQL

 ,[FDB商品関連].[メーカーコード]
 ,[FDB商品関連].[メーカープライベートコード]
 ,[FDB商品関連].[共通商品コード]
 ,[FDB商品関連].[ITFコード]
 ,[FDB商品関連].[FDBFLG]
 ,:flag AS [登録フラグ]
 ,:number AS [優先フラグ]
FROM
  [M_FDB商品関連_企業] AS [FDB商品関連]
INNER JOIN
  [M_FDB商品情報_商品基本他_企業] AS [FDB商品情報]
ON
SQL;
            if ($i === 1) {
                $parts .= /** @lang text */
                    <<<SQL
  [FDB商品関連].[企業CD] = [FDB商品情報].[企業CD]
SQL;
            } else {
                $parts .= /** @lang text */
                    <<<SQL
  (
    CASE
      WHEN [FDB商品関連].[FDBFLG] = 1
      THEN 0
      ELSE [FDB商品関連].[業者CD]
    END
  ) = [FDB商品情報].[業者CD]
SQL;
            }

            $parts .= /** @lang text */
                <<<SQL
AND
  [FDB商品関連].[メーカーコード] = [FDB商品情報].[メーカーコード]
AND
  [FDB商品関連].[メーカープライベートコード] = [FDB商品情報].[メーカープライベートコード]
AND
  [FDB商品関連].[共通商品コード] = [FDB商品情報].[共通商品コード]
SQL;

            if ($i <> 1) {
                //--M_FDBASPIT使用期間のJOIN
                $parts .= /** @lang text */
                    <<<SQL
LEFT JOIN
  [M_FDBASPIT使用期間]
ON
  [FDB商品情報].[業者CD] = [M_FDBASPIT使用期間].[業者CD]
AND
  [FDB商品情報].[メーカーコード] = [M_FDBASPIT使用期間].[メーカーコード]
AND
  [FDB商品情報].[メーカープライベートコード] = [M_FDBASPIT使用期間].[メーカープライベートコード]
AND
  [FDB商品情報].[共通商品コード] = [M_FDBASPIT使用期間].[共通商品コード]
SQL;
            }

            $parts .= /** @lang text */
                <<<SQL
WHERE
  [FDB商品関連].[業者CD] = :gyoshaCD
AND
  [FDB商品関連].[企業CD] = :kigyoCD
AND
  [FDB商品関連].[業者食材CD] = :gyoshaShokuzaiCD

SQL;

            if ($i < 4) {
                $parts .= /** @lang text */
                    <<<SQL
AND
  [FDB商品関連].[TBLFLG] = :TBLFLG

SQL;
            }

            if ($i <> 1) {
                $parts .= /** @lang text */
                    <<<SQL
AND
  (
    CASE
      WHEN IsNull([M_FDBASPIT使用期間].[ASPIT使用開始日], '') = ''
      THEN '0000/00/00'
      ELSE [M_FDBASPIT使用期間].[ASPIT使用開始日]
    END
  ) <= :dateTimeStart
AND
  (
    CASE
      WHEN IsNull([M_FDBASPIT使用期間].[ASPIT使用終了日], '') = ''
      THEN '9999/99/99'
      ELSE [M_FDBASPIT使用期間].[ASPIT使用終了日]
    END
    ) >= :dateTimeEnd

SQL;
            }

            switch ($i) {
                case 1:
                    // 何もしない
                    break;
                case 2:
                    $parts = str_replace('[M_FDB商品情報_商品基本他_企業]', '[M_FDB商品情報_商品基本他]', $parts);
                    break;
                case 3:
                    $parts = str_replace('[M_FDB商品情報_商品基本他_企業]', '[M_FDB商品情報_商品基本他]', $parts);
                    break;
                case 4:
                case 5:
                    $parts = str_replace('[M_FDB商品関連_企業]', '[M_FDB商品関連]', $parts);
                    $parts = str_replace('[M_FDB商品情報_商品基本他_企業]', '[M_FDB商品情報_商品基本他]', $parts);
                    break;
            }

            $num = sprintf('%02d', $i);
            $parts = str_replace(':flag', ':flag_' . $num, $parts);
            $parts = str_replace(':number', ':number_' . $num, $parts);
            $parts = str_replace(':gyoshaCD', ':gyoshaCD_' . $num, $parts);
            $parts = str_replace(':kigyoCD', ':kigyoCD_' . $num, $parts);
            $parts = str_replace(':gyoshaShokuzaiCD', ':gyoshaShokuzaiCD_' . $num, $parts);
            if ($i < 4) {
                $parts = str_replace(':TBLFLG', ':TBLFLG_' . $num, $parts);
            }
            if ($i <> 1) {
                $parts = str_replace(':dateTimeStart', ':dateTimeStart_' . $num, $parts);
                $parts = str_replace(':dateTimeEnd', ':dateTimeEnd_' . $num, $parts);
            }

            //優先順位が1以外の場合はUNION
            if ($i <> 1) {
                $sql .= ' UNION ';
            }
            $sql .= $parts;
        }

        $sql .= " ORDER BY [優先フラグ]";

        $gyoshaCD = $data['仕入先CD'];
        $kigyoCD = $data['企業CD'];
        $gyoshaShokuzaiCD = !empty($data['仕入先食材CD']) ? $data['仕入先食材CD'] : '';
        $dateTimeStart = date_create_immutable('now')->format(DateTimeUtility::DATE);
        $dateTimeEnd = date_create_immutable('-1 year')->format(DateTimeUtility::DATE);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('flag_01', 1);
        $stmt->bindIntValue('number_01', 1);
        $stmt->bindIntValue('gyoshaCD_01', $gyoshaCD);
        $stmt->bindIntValue('kigyoCD_01', $kigyoCD);
        $stmt->bindStrValue('gyoshaShokuzaiCD_01', $gyoshaShokuzaiCD);
        $stmt->bindIntValue('TBLFLG_01', 1); // M_FDB商品関連_企業・TBLFLG：外食企業登録商品

        $stmt->bindIntValue('flag_02', 0);
        $stmt->bindIntValue('number_02', 2);
        $stmt->bindIntValue('gyoshaCD_02', $gyoshaCD);
        $stmt->bindIntValue('kigyoCD_02', $kigyoCD);
        $stmt->bindStrValue('gyoshaShokuzaiCD_02', $gyoshaShokuzaiCD);
        $stmt->bindIntValue('TBLFLG_02', 0); // M_FDB商品関連_企業・TBLFLG：ﾒｰｶｰ／仕入先登録商品
        $stmt->bindStrValue('dateTimeStart_02', $dateTimeStart);
        $stmt->bindStrValue('dateTimeEnd_02', $dateTimeEnd);

        $stmt->bindIntValue('flag_03', 0);
        $stmt->bindIntValue('number_03', 3);
        $stmt->bindIntValue('gyoshaCD_03', $gyoshaCD);
        $stmt->bindIntValue('kigyoCD_03', 0);
        $stmt->bindStrValue('gyoshaShokuzaiCD_03', $gyoshaShokuzaiCD);
        $stmt->bindIntValue('TBLFLG_03', 0); // M_FDB商品関連_企業・TBLFLG：ﾒｰｶｰ／仕入先登録商品
        $stmt->bindStrValue('dateTimeStart_03', $dateTimeStart);
        $stmt->bindStrValue('dateTimeEnd_03', $dateTimeEnd);

        $stmt->bindIntValue('flag_04', 0);
        $stmt->bindIntValue('number_04', 4);
        $stmt->bindIntValue('gyoshaCD_04', $gyoshaCD);
        $stmt->bindIntValue('kigyoCD_04', $kigyoCD);
        $stmt->bindStrValue('gyoshaShokuzaiCD_04', $gyoshaShokuzaiCD);
        $stmt->bindStrValue('dateTimeStart_04', $dateTimeStart);
        $stmt->bindStrValue('dateTimeEnd_04', $dateTimeEnd);

        $stmt->bindIntValue('flag_05', 0);
        $stmt->bindIntValue('number_05', 5);
        $stmt->bindIntValue('gyoshaCD_05', $gyoshaCD);
        $stmt->bindIntValue('kigyoCD_05', 0);
        $stmt->bindStrValue('gyoshaShokuzaiCD_05', $gyoshaShokuzaiCD);
        $stmt->bindStrValue('dateTimeStart_05', $dateTimeStart);
        $stmt->bindStrValue('dateTimeEnd_05', $dateTimeEnd);

        //複数項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す
            return array();
        }

    }

    /**
     * 非公開フラグを取得する
     *
     * ※[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] > 0の場合にのみ呼び出される想定
     *
     * @param array $fdbData FDB商品関連レコードデータ
     * @return array 非公開フラグを取得する
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectCloseFlag(array $fdbData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
   [品質非公開ﾌﾗｸﾞ]
  ,[価格非公開ﾌﾗｸﾞ]
FROM
   [M_FDB公開商品]
WHERE [企業CD] = :kigyoCD
  AND [業者CD] = :gyoshaCD
  AND [メーカーコード] = :makerCD
  AND [メーカープライベートコード] = :makerPrivateCD
  AND [共通商品コード] = :shohinCD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCD', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyoshaCD', $fdbData['FDB業者CD']);
        $stmt->bindStrValue('makerCD', $fdbData['メーカーコード']);
        $stmt->bindStrValue('makerPrivateCD', $fdbData['メーカープライベートコード']);
        $stmt->bindStrValue('shohinCD', $fdbData['共通商品コード']);
        //更新処理
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合はデフォルト値
            return ['品質非公開ﾌﾗｸﾞ' => 0, '価格非公開ﾌﾗｸﾞ' => 0];
        }
    }

    /**
     * 取得した食の安心情報をワークテーブルに保存
     *
     * ※[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] > 0の場合にのみ呼び出される想定
     *
     * @param array $fdbData FDB商品関連レコードデータ
     * @param array $data    [WM_食材承認一覧]のレコードデータ
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFDBData(array $fdbData, array $data): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_食材承認一覧]
SET
   [FDB業者コード] = :FDBCode
  ,[メーカーコード] = :makerCD
  ,[メーカープライベートコード] = :makerPrivateCD
  ,[共通商品コード] = :shohinCD
  ,[ITFコード] = :ITFCode
  ,[FDBFLG] = :FDBFLG
  ,[登録フラグ] = :submitFLG
  ,[品質非公開フラグ設定] = :qualityCloseFlag
  ,[価格非公開フラグ設定] = :priceCloseFlag
  ,[FDBチェック済フラグ] = 1
WHERE
     [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [食材ID] = :shokuzaiId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('FDBCode', $fdbData['FDB業者CD']);
        $stmt->bindStrValue('makerCD', $fdbData['メーカーコード']);
        $stmt->bindStrValue('makerPrivateCD', $fdbData['メーカープライベートコード']);
        $stmt->bindStrValue('shohinCD', $fdbData['共通商品コード']);
        $stmt->bindStrValue('ITFCode', $fdbData['ITFコード']);
        $stmt->bindStrValue('FDBFLG', $fdbData['FDBFLG']);
        $stmt->bindIntValue('submitFLG', $fdbData['登録フラグ']);
        $stmt->bindIntValue('qualityCloseFlag', $fdbData['品質非公開ﾌﾗｸﾞ']);
        $stmt->bindIntValue('priceCloseFlag', $fdbData['価格非公開ﾌﾗｸﾞ']);
        $stmt->bindStrValue('createDateTime', $data['作成日時']);
        $stmt->bindStrValue('aspitId', $data['AspitID']);
        $stmt->bindIntValue('kigyoCode', $data['企業CD']);
        $stmt->bindIntValue('shokuzaiId', $data['食材ID']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WM_食材承認一覧].[FDBチェック済フラグ] = 1 に更新
     *
     * ※[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] > 0の場合にのみ呼び出される想定
     *
     * @param array $data [WM_食材承認一覧]のレコードデータ
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFDBCheck(array $data): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_食材承認一覧]
SET
   [FDBチェック済フラグ] = 1
WHERE
     [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [食材ID] = :shokuzaiId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['作成日時']);
        $stmt->bindStrValue('aspitId', $data['AspitID']);
        $stmt->bindIntValue('kigyoCode', $data['企業CD']);
        $stmt->bindIntValue('shokuzaiId', $data['食材ID']);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    /**
     * 処理中データのレコードを削除する処理
     *
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteProcessing(): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_業者企業食材_処理中]
WHERE dbo.[M_業者企業食材_処理中].[処理開始日時] < :datetime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('datetime', date_create_immutable('now')->modify('-1 hour')->format(DateTimeUtility::DATE_TIME));
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * 処理中データの作成
     *
     * @param string $shoriId        処理ID
     * @param string $createDateTime [WM_食材承認一覧].[作成日時]
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertProcessing(string $shoriId, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_業者企業食材_処理中]
(
   [食材ID]
  ,[処理ID]
  ,[処理開始日時]
)
SELECT
   [食材ID]
  ,:shoriId
  ,:dateTime
FROM [WM_食材承認一覧] WITH(NOLOCK)
WHERE [AspitID] = :aspitID
  AND [作成日時] = :createDateTime
  AND [処理対象ﾌﾗｸﾞ] = 1
  AND NOT EXISTS (
    SELECT * FROM [M_業者企業食材_処理中]
    WHERE [WM_食材承認一覧].[食材ID] = [M_業者企業食材_処理中].[食材ID]
  )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('dateTime', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //登録処理
        return $stmt->executeSql();

    }

    /**
     * [L_食材承認実行ログ]および、[L_食材承認実行ログ_検索条件] の登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [L_食材承認実行ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShoninLogTables(array $requestData): string
    {
        $shoriId = $this->insertShoninLog($requestData);
        $this->insertShoninCriteria($shoriId, $requestData);
        return $shoriId;
    }

    /**
     * L_食材承認実行ログの登録
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [L_食材承認実行ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShoninLog(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_食材承認実行ログ]
  ([SESSIONID]
  ,[作成日時]
  ,[ｻｰﾊﾞｰ名]
  ,[実行日時]
  ,[企業CD]
  ,[実行ﾕｰｻﾞID]
  ,[ComType]
  ,[処理ｽﾃｰﾀｽ]
  ,[処理ﾓｰﾄﾞ]
  )
VALUES
  (:sessionId
  ,:createDateTime
  ,:serverName
  ,:dateTime
  ,:kigyoCD
  ,:logonUserId
  ,:logonUserType
  ,0
  ,:shoriMode
  )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('dateTime', date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCD', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('logonUserType', $this->getAspitSession()->logonUserType());
        $stmt->bindIntValue('shoriMode', $requestData['shoriMode']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * L_食材承認実行ログ_検索条件の登録
     *
     * @param string $shoriId     [L_食材承認実行ログ].[処理ID]
     * @param array  $requestData 画面からのリクエストデータ
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShoninCriteria(string $shoriId, array $requestData): int
    {
        $criteriaList = $this->createCriteriaList($requestData);

        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_食材承認実行ログ_検索条件]
  ([処理ID]
  ,[表示ID]
  ,[検索条件名]
  ,[検索条件値]
  )
VALUES
  (:shoriId, :orderNumber, :criteriaName, :criteriaValue)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_{$suffix}, :orderNumber_{$suffix}, CONVERT(varchar(20), :criteriaName_{$suffix}), CONVERT(varchar(100), :criteriaValue_{$suffix}))";
        }
        $sql = str_replace('(:shoriId, :orderNumber, :criteriaName, :criteriaValue)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindIntValue('orderNumber_' . $suffix, $orderNumber);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $rowCount;
    }

    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $fileName       ファイル名
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, string $fileName, array $requestData, string $programId): string
    {
        $criteriaList = $this->createCriteriaList($requestData);

        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, $fileName);
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * 画面からのリクエストデータを元に検索条件情報リスト$criteriaListを作成する処理。
     *
     * @param array $requestData  画面からのリクエストデータ
     * @return array              [
     *                            'name'  => 検索条件名,
     *                            'value' => 検索条件値,
     *                            ]
     *                            を登録件数分格納した二次元配列
     */
    private function createCriteriaList(array $requestData): array
    {
        $criteriaList = [];

        //--ダウンロード対象
        $searchType = $requestData['searchType'];
        if ($searchType === '1') {
            $criteria = '承認履歴';
        } else {
            $criteria = '承認一覧';
        }
        $criteriaList[] = ['name' => 'ダウンロード対象', 'value' => $criteria];

        //--ステータス
        if ($searchType === '1') {
            if ($requestData['statusHistory'] === '1') {
                $criteria = '承認済';
            } else {
                $criteria = '全件';
            }
            $criteriaList[] = ['name' => 'ステータス', 'value' => $criteria];
        } else {
            $endDateUpdate = function ($requestData) {
                $list = [];
                if ($requestData['onlyEndDateUpdate']) {
                    $list[] = '取扱終了日の更新のみ';
                }
                if ($requestData['expectEndDateUpdate']) {
                    $list[] = '取扱終了日の更新を除く';
                }
                return $this->notEmpty($list) ? '（' . implode('、', $list) . '）' : '';
            };
            if (key_exists('status', $requestData)) {
                //ラジオボタン
                $statusValue = function ($status, $endDateUpdate) {
                    switch ($status) {
                        case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_INSERT:
                            return '未承認（新規のみ）';
                        case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_UPDATE:
                            return '未承認（更新のみ）' . $endDateUpdate;
                        case Tmf420StatusDefine::CONDITION_STATUS_UNAPPROVED_BOTH:
                            return '未承認（新規／更新）' . $endDateUpdate;
                        case Tmf420StatusDefine::CONDITION_STATUS_NOT_CHECKED:
                            return '未チェック';
                        case Tmf420StatusDefine::CONDITION_STATUS_CHECKED:
                            return 'チェック済';
                        case Tmf420StatusDefine::CONDITION_STATUS_APPROVED:
                            return '却下';
                        case Tmf420StatusDefine::CONDITION_STATUS_REJECTED:
                            return '承認済';
                        default:
                            return '全件';
                    }
                };
                $criteriaList[] = ['name' => 'ステータス', 'value' => $statusValue($requestData['status'], $endDateUpdate($requestData))];
            } else {
                //チェックボックス
                $statusList = [];
                if ($requestData['isYet']) {
                    $statusList[] = '未承認';
                }
                if ($requestData['isAlready']) {
                    $statusList[] = '一次承認済';
                }
                if ($requestData['isShoninAndNotChecked']) {
                    $statusList[] = '最終承認済／未チェック';
                }
                if ($requestData['isShonin']) {
                    $statusList[] = '最終承認済';
                }
                if ($requestData['isRemand']) {
                    $statusList[] = '差し戻し';
                }
                if ($requestData['isReject']) {
                    $statusList[] = '却下';
                }
                if ($requestData['isShoninAndChecked']) {
                    $statusList[] = '最終承認済／チェック済';
                }
                $notShoninValue = function ($notShonin, $endDateUpdate) {
                    switch ($notShonin) {
                        case '0':
                            return '（新規／更新）' . $endDateUpdate;
                        case '1':
                            return '（新規のみ）';
                        case '2':
                            return '（更新のみ）' . $endDateUpdate;
                        default:
                            return '';
                    }
                };
                $criteriaList[] = [
                    'name'  => 'ステータス',
                    'value' => implode('、', $statusList) . $notShoninValue($requestData['notShonin'], $endDateUpdate($requestData))
                ];
            }
        }
        //--食材承認担当
        if (key_exists('shoninUserLabel', $requestData)) {
            $criteriaList[] = ['name' => '食材承認担当', 'value' => $requestData['shoninUserLabel']];
        }
        if ($requestData['fcmode'] === FcMode::SVR) {
            //--企業名
            $criteriaList[] = ['name' => '企業名', 'value' => $requestData['kigyoName']];
        }
        //--仕入先名
        $criteriaList[] = ['name' => '仕入先名', 'value' => $requestData['shiiresakiName']];
        //--大分類名
        $criteriaList[] = ['name' => '大分類名', 'value' => $requestData['daibunruiName']];
        //--中分類名
        if (key_exists('chubunruiName', $requestData)) {
            $criteriaList[] = ['name' => '中分類名', 'value' => $requestData['chubunruiName']];
        }
        //--企業食材コード
        $criteria = '指定無し';
        switch ($requestData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（値指定）';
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
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（前方一致）';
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
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => '企業食材コード', 'value' => $criteria];

        //--企業食材名称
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
        $criteriaList[] = ['name' => '企業食材名称', 'value' => $criteria];

        //--対象期間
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

        //--表示順
        $criteria = '';
        switch ($requestData[($searchType === '1') ? 'sequenceHistory' : 'sequence']) {
            case '0':
                $criteria = '企業食材コード';
                break;
            case '1':
                $criteria = '大分類';
                break;
            case '2':
                $criteria = '大分類／中分類';
                break;
            case '3':
                $criteria = '仕入先コード';
                break;
            case '4':
                $criteria = '承認日時（降順）';
                break;
            case '5':
                $criteria = '仕入先コード、企業食材コード';
                break;
            case '6':
                $criteria = '仕入先コード、仕入食材コード';
                break;
        }
        $criteriaList[] = ['name' => '表示順', 'value' => $criteria];

        return $criteriaList;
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

    //region 履歴レイヤ用

    /**
     * [L_ダウンロードログF] の取得処理
     *
     * @param string $fcmode   FCMode 。
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）
     *
     * @param string $fcmode   FCMode 。
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }


    /**
     * [L_食材承認実行ログ] の取得処理
     *
     * @param int  $keepDays    表示日数
     * @param bool $isCheckMode チェック起動
     * @return array [L_食材承認実行ログ]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninLog(int $keepDays, bool $isCheckMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理ID]
,ログ.[実行日時]
,ログ.[実行ﾕｰｻﾞID]
,ログ.[処理ｽﾃｰﾀｽ]
,ログ.[対象件数]
,ログ.[処理件数]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_食材承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[実行日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :logonUserType
 AND ログ.[企業CD] = :kigyoCode
 AND ログ.[処理ﾓｰﾄﾞ] = :shoriMode
 ORDER BY ログ.[実行日時] DESC
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('shoriMode', $isCheckMode ? 1 : 0);
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_食材承認実行ログ_検索条件] の取得処理（承認履歴の検索条件の取得）
     *
     * @param int  $keepDays    表示日数
     * @param bool $isCheckMode チェック起動
     * @return array ３次元配列（ [ 処理ID =>[L_食材承認実行ログ_検索条件]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninCriteria(int $keepDays, bool $isCheckMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示ID]
,[検索条件名]
,[検索条件値]
 FROM [L_食材承認実行ログ_検索条件] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_食材承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_食材承認実行ログ_検索条件].[処理ID]
 AND ログ.[実行日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :logonUserType
 AND ログ.[企業CD] = :kigyoCode
 AND ログ.[処理ﾓｰﾄﾞ] = :shoriMode
)
 ORDER BY
 [処理ID] DESC
,[表示ID]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('shoriMode', $isCheckMode ? 1 : 0);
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
     * [L_食材承認実行ログ_未承認件数] の取得処理（承認履歴の未承認件数の取得）
     *
     * @param int  $keepDays    表示日数
     * @param bool $isCheckMode チェック起動
     * @return array ３次元配列（ [ 処理ID =>[L_食材承認実行ログ_検索条件]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninUnapproved(int $keepDays, bool $isCheckMode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[仕入先CD]
,[仕入先略称]
,[未承認件数]
 FROM [L_食材承認実行ログ_未承認件数] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_食材承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_食材承認実行ログ_未承認件数].[処理ID]
 AND ログ.[実行日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ComType] = :logonUserType
 AND ログ.[企業CD] = :kigyoCode
 AND ログ.[処理ﾓｰﾄﾞ] = :shoriMode
)
 ORDER BY
 [処理ID] DESC
,[仕入先CD]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('shoriMode', $isCheckMode ? 1 : 0);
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
     * [L_食材承認実行ログ] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectShoninErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[実行日時]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_食材承認実行ログ] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[企業CD] = :kigyoCode
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        /** @noinspection SpellCheckingInspection アスピット指定のファイル名なのでスペルチェックの例外 */
        $fileName = 'error_shouninrireki_' . date_create_immutable($fileInfo['実行日時'])->format('YmdHis') . '.csv';
        $filePath = $fileInfo['保存先ﾌｧｲﾙﾊﾟｽ'];
        return [$fileName, $filePath];
    }
    //endregion

    /**
     * [L_食材承認実行ログ].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_食材承認実行ログ] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
}
