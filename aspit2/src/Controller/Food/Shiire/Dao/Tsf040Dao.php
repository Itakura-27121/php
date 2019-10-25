<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Shiire\Tsf040Controller;


/**
 * 「仕入伝票一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
 */
class Tsf040Dao extends BaseAspitFoodDao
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
     * 設定リストの取得処理。
     *
     * @param string $fcMode FCMode
     * @return array 設定リスト
     * @throws AspitDatabaseException
     */
    public function selectSettingList(string $fcMode): array
    {
        $settingList = [];
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $settingList['金額表示可否'] = false;
        } else {
            $settingList['金額表示可否'] = $this->selectExistTankaUseTenpo($fcMode);
        }
        $settingList += $this->selectSummaryAndRemarksKubun($fcMode);
        $settingList['新規登録ボタン表示可否'] = $this->selectExistNewDenpyoInsertKubun($fcMode);
        $settingList['ソフメリ使用企業の有無'] = $this->selectExistUseSoftMerit($fcMode);

        $settingList['発注書兼納品書No表示可否'] = $settingList['ソフメリ使用企業の有無'];
        $settingList['摘要表示可否'] = ($settingList['摘要区分'] !== '0');
        $settingList['備考表示可否'] = ($settingList['備考区分'] !== '0' || $settingList['ソフメリ使用企業の有無']);
        return $settingList;

    }

    /**
     * 店舗単価を使用する店舗の存在チェック
     *
     * @param string $fcMode FCMode
     * @return bool true:存在
     * @throws AspitDatabaseException
     */
    private function selectExistTankaUseTenpo(string $fcMode): bool
    {
        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $sql = <<<SQL
SELECT
  [FC区分]
FROM [M_店舗] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode_01
  AND [FC区分] = 1
SQL;

        $parameterInfoList->addStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());

        if ($fcMode === FcMode::FC_SER) {
            $union = <<<SQL
SELECT
  [FC区分]
FROM [M_店舗] WITH(NOLOCK)
WHERE [FCｻﾞｰ企業CD] = :kigyoCode_02
  AND [FC区分] = 1
SQL;

            $sql .= ' UNION ' . $union;
            $parameterInfoList->addStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectExistData();
    }

    /**
     * 摘要区分使用可否チェック、備考区分使用可否チェック
     *
     * @param string $fcMode FCMode
     * @return array 摘要区分、備考区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSummaryAndRemarksKubun(string $fcMode): array
    {
        $parameterInfoList = new ParameterInfoList();
        if ($fcMode !== FcMode::FC_SER) {
            //SQL構築
            $sql = <<<SQL
SELECT
  MAX([摘要区分]) AS [摘要区分] 
 ,MAX([備考区分]) AS [備考区分]
FROM [M_摘要管理] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode_01
SQL;

            $parameterInfoList->addStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());

        } else {
            //SQL構築
            $sql = <<<SQL
SELECT 
  MAX([摘要区分]) AS [摘要区分] 
 ,MAX([備考区分]) AS [備考区分]
FROM (
    SELECT
      [摘要区分]
     ,[備考区分]
    FROM [M_摘要管理] WITH(NOLOCK)
    WHERE [企業CD] = :kigyoCode_01
    
    UNION
    
    SELECT
      [摘要区分]
     ,[備考区分]
    FROM [M_摘要管理] WITH(NOLOCK)
      INNER JOIN [M_店舗仕入先選択] WITH(NOLOCK)
               ON [M_摘要管理].[企業CD] = [M_店舗仕入先選択].[企業CD]
              AND [M_摘要管理].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
      INNER JOIN [M_店舗] WITH(NOLOCK)
               ON [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
              AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
    WHERE [FCｻﾞｰ企業CD] = :kigyoCode_02
) TMP
SQL;

            $parameterInfoList->addStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());
            $parameterInfoList->addStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '摘要区分' => '0',
                '備考区分' => '0'
            ];
        }
    }

    /**
     * 新規登録ボタンの表示可否チェック
     *
     * @param string $fcMode FCMode
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistNewDenpyoInsertKubun(string $fcMode)
    {
        $parameterInfoList = new ParameterInfoList();
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //SQL構築
            $sql = <<<SQL
SELECT
  TOP 1 [M_企業仕入先].[企業CD]
FROM [M_企業仕入先] WITH(NOLOCK)
  INNER JOIN [M_店舗仕入先選択] WITH(NOLOCK)
           ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
          AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
  INNER JOIN [M_店舗] WITH(NOLOCK)
           ON [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
          AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
WHERE [M_店舗仕入先選択].[企業CD] = :kigyoCode_01
  AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode
  AND [M_企業仕入先].[新規伝票登録制御区分] = 0
  AND [M_店舗仕入先選択].[自動検品区分] <> 1
SQL;

            $parameterInfoList->addStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());
            $parameterInfoList->addStrValue('tenpoCode', $this->getAspitSession()->workBrcCode());

        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 TOP 1 [M_企業仕入先].[企業CD]
FROM [M_企業仕入先] WITH(NOLOCK)
  INNER JOIN [M_店舗仕入先選択] WITH(NOLOCK)
           ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
          AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
WHERE [M_企業仕入先].[企業CD] = :kigyoCode_01
  AND ( [M_企業仕入先].[新規伝票登録制御区分] = 0
         OR [M_企業仕入先].[新規伝票登録制御区分] = 1 )
  AND [M_店舗仕入先選択].[自動検品区分] <> 1

SQL;

            $parameterInfoList->addStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());

            if ($fcMode === FcMode::FC_SER) {
                $union = <<<SQL
SELECT
 TOP 1 [M_企業仕入先].[企業CD]
FROM [M_企業仕入先] WITH(NOLOCK)
  INNER JOIN [M_店舗仕入先選択] WITH(NOLOCK)
           ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
          AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
  INNER JOIN [M_店舗] WITH(NOLOCK)
           ON [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
          AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
WHERE [FCｻﾞｰ企業CD] = :kigyoCode_02
  AND ( [M_企業仕入先].[新規伝票登録制御区分] = 0
         OR [M_企業仕入先].[新規伝票登録制御区分] = 1 )
  AND [M_店舗仕入先選択].[自動検品区分] <> 1
SQL;

                $sql .= ' UNION ' . $union;
                $parameterInfoList->addStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectExistData();
    }

    /**
     * ソフメリ使用企業の存在チェック
     *
     * @param string $fcMode FCMode
     * @return bool true:存在
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistUseSoftMerit(string $fcMode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 TOP 1 * 
FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  INNER JOIN [M_店舗] WITH(NOLOCK)
           ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_店舗].[企業CD]
WHERE [M_店舗].[企業CD] = :kigyoCode
 AND [M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 1
SQL;

        if ($fcMode === FcMode::FC_SER) {
            $sql = str_replace("WHERE [M_店舗].[企業CD] = :kigyoCode", "WHERE [M_店舗].[FCｻﾞｰ企業CD] = :kigyoCode", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 伝票の存在チェック
     *
     * @param string $kigyoCode
     * @param string $tenpoCode
     * @param string $denpyoNo
     * @return bool true:表示
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDenpyo(string $kigyoCode, string $tenpoCode, string $denpyoNo): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 * 
FROM [S_仕入伝票HF] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [企業伝票番号] = :denpyoNo

SQL;
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  AND [店舗CD] = :tenpoCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($kigyoCode === '0') {
            $kigyoCode = $this->getAspitSession()->workComCode();
        }
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        if ($this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        return $stmt->selectExistData();
    }

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $fcmode         FCMode
     * @param string $tenpoKubun     店舗区分
     * @param array  $settingList    設定リスト
     * @param string $baseDate       閉店基点日
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException 検索結果最大件数超過時
     */
    public function insertWorkTable(string $createDateTime, array $criteria, string $fcmode, string $tenpoKubun, array $settingList, string $baseDate): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //ワークテーブルに伝票データを登録
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria, $fcmode);
        // ワークデータ件数の上限オーバーチェック
        if ($rowCount > Tsf040Controller::MEISAI_MAX_COUNT) {
            throw new AspitRecordLimitOverException(Tsf040Controller::MEISAI_MAX_COUNT);
        }
        //ワークテーブルに明細表示データを登録
        $rowCount += $this->insertWorkMeisaiByCriteria($createDateTime, $criteria, $fcmode, $tenpoKubun, $settingList, $baseDate);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTS_仕入伝票一覧_伝票HF]
 WHERE [dbo].[WTS_仕入伝票一覧_伝票HF].[作成日時] = :createDateTime
 AND [dbo].[WTS_仕入伝票一覧_伝票HF].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTS_仕入伝票一覧]
 WHERE [dbo].[WTS_仕入伝票一覧].[作成日時] = :createDateTime
 AND [dbo].[WTS_仕入伝票一覧].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの登録処理（伝票データ）。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $fcmode         FCMode
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria, string $fcmode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTS_仕入伝票一覧_伝票HF] 
  ([作成日時]
  ,[AspitID]
  ,[企業CD]
  ,[企業伝票番号]
  ,[元企業伝票番号]
  ,[仕入先伝票番号]
  ,[店舗CD]
  ,[部門CD]
  ,[仕入先CD]
  ,[仕入先営業所CD]
  ,[科目CD]
  ,[発注日]
  ,[仕入日]
  ,[精算仕入日]
  ,[検品区分]
  ,[伝票区分]
  ,[支払区分]
  ,[店舗伝票合計金額]
  ,[店舗伝票外税対象金額]
  ,[店舗伝票内税対象金額]
  ,[店舗伝票外税消費税金額]
  ,[店舗伝票内税消費税金額]
  ,[伝票合計金額]
  ,[伝票外税対象金額]
  ,[伝票内税対象金額]
  ,[伝票外税消費税金額]
  ,[伝票内税消費税金額]
  ,[検品日時]
  ,[更新ﾌﾗｸﾞ]
  ,[伝票発行区分]
  ,[備考]
  ,[摘要設定]
  ,[ﾕｰｻﾞID]
  ,[更新日付]
  ,[配送ﾊﾟﾀｰﾝCD]
) 

SELECT TOP (1000)
   :createDateTime AS [作成日時]
  ,:aspitId AS [AspitID]
  ,[S_仕入伝票HF].[企業CD]
  ,[S_仕入伝票HF].[企業伝票番号]
  ,[S_仕入伝票HF].[元企業伝票番号]
  ,[S_仕入伝票HF].[仕入先伝票番号]
  ,[S_仕入伝票HF].[店舗CD]
  ,[S_仕入伝票HF].[部門CD]
  ,[S_仕入伝票HF].[仕入先CD]
  ,[S_仕入伝票HF].[仕入先営業所CD]
  ,[S_仕入伝票HF].[科目CD]
  ,[S_仕入伝票HF].[発注日]
  ,[S_仕入伝票HF].[仕入日]
  ,[S_仕入伝票HF].[精算仕入日]
  ,[S_仕入伝票HF].[検品区分]
  ,[S_仕入伝票HF].[伝票区分]
  ,[S_仕入伝票HF].[支払区分]
  ,[S_仕入伝票HF].[店舗伝票合計金額]
  ,[S_仕入伝票HF].[店舗伝票外税対象金額]
  ,[S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
  ,[S_仕入伝票HF].[店舗伝票外税消費税金額]
  ,[S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
  ,[S_仕入伝票HF].[伝票合計金額]
  ,[S_仕入伝票HF].[伝票外税対象金額]
  ,[S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額]
  ,[S_仕入伝票HF].[伝票外税消費税金額]
  ,[S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額]
  ,[S_仕入伝票HF].[検品日時]
  ,[S_仕入伝票HF].[更新ﾌﾗｸﾞ]
  ,[S_仕入伝票HF].[伝票発行区分]
  ,[S_仕入伝票HF].[備考]
  ,[S_仕入伝票HF].[摘要設定]
  ,[S_仕入伝票HF].[ﾕｰｻﾞID]
  ,[S_仕入伝票HF].[更新日付]
  ,ISNULL([S_仕入伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD], -9999)
 FROM [S_仕入伝票HF] WITH(NOLOCK)
 LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
   ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_仕入伝票HF].[企業CD]
  AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
WHERE [S_仕入伝票HF].[伝票区分] <> 2
SQL;
        //検索結果の最大件数
        $limitCount = Tsf040Controller::MEISAI_MAX_COUNT + 1;
        $search = 'SELECT TOP (1000)';
        $replace = "SELECT TOP ({$limitCount})";
        $sql = str_replace($search, $replace, $sql);

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $aspitSession = $this->getAspitSession();
        if ($fcmode !== FcMode::FC_SER || ($fcmode === FcMode::FC_SER && $criteria['kigyo'] === $aspitSession->workComCode())) {
            //FCザー以外の場合、またはFCザーかつ自企業選択時
            $sql .= ' AND [S_仕入伝票HF].[企業CD] = :kigyoCode';
            $parameterInfoList->addStrValue('kigyoCode', $aspitSession->workComCode());
        } else {
            if ($criteria['kigyo'] === '0') {
                //FCザーで企業選択無しの場合
                $sql .= <<<PARTS
 AND ([S_仕入伝票HF].[企業CD] = :kigyoCode
 OR EXISTS
 (SELECT * FROM [M_店舗] WITH(NOLOCK)
   WHERE [M_店舗].[FCｻﾞｰ企業CD] = :fcZerKigyoCode
     AND [S_仕入伝票HF].[企業CD] = [M_店舗].[企業CD]
     AND [S_仕入伝票HF].[店舗CD] = [M_店舗].[店舗CD]
 )
)
PARTS;

                $parameterInfoList->addStrValue('kigyoCode', $aspitSession->workComCode());
                $parameterInfoList->addStrValue('fcZerKigyoCode', $aspitSession->workComCode());
            } else {
                //FCザーで企業選択ありの場合
                $sql .= <<<PARTS
 AND [S_仕入伝票HF].[企業CD] = :kigyoCode
 AND EXISTS
 (SELECT * FROM [M_店舗] WITH(NOLOCK)
   WHERE [M_店舗].[FCｻﾞｰ企業CD] = :fcZerKigyoCode
     AND [S_仕入伝票HF].[企業CD] = [M_店舗].[企業CD]
     AND [S_仕入伝票HF].[店舗CD] = [M_店舗].[店舗CD]
 )
PARTS;

                $parameterInfoList->addStrValue('kigyoCode', $criteria['kigyo']);
                $parameterInfoList->addStrValue('fcZerKigyoCode', $aspitSession->workComCode());
            }
        }


        // 仕入日
        switch ($criteria['dateMethod']) {
            case CodeMethod::VALUE: // 単日指定
                if ($this->notEmpty($criteria['dateBaseDateFrom'])) {
                    $sql .= "  AND [S_仕入伝票HF].[仕入日] = :dateBaseDateFrom_base ";
                    $parameterInfoList->addStrValue('dateBaseDateFrom_base', $criteria['dateBaseDateFrom']);
                }
                break;
            case CodeMethod::RANGE: // 範囲指定
                if ($this->notEmpty($criteria['dateBaseDateFrom'])) {
                    $sql .= "  AND [S_仕入伝票HF].[仕入日] >= :dateBaseDateFrom_base ";
                    $parameterInfoList->addStrValue('dateBaseDateFrom_base', $criteria['dateBaseDateFrom']);
                }
                if ($this->notEmpty($criteria['dateBaseDateTo'])) {
                    $sql .= "  AND [S_仕入伝票HF].[仕入日] <= :dateBaseDateTo_base ";
                    $parameterInfoList->addStrValue('dateBaseDateTo_base', $criteria['dateBaseDateTo']);
                }
                break;
        }

        //店舗
        if ($this->notEmpty($criteria['tenpo']) && $criteria['tenpo'] <> '0') {
            $sql .= "  AND [S_仕入伝票HF].[店舗CD] = :tenpoCode_base ";
            $parameterInfoList->addIntValue('tenpoCode_base', substr($criteria['tenpo'], 8, 4));
        } else if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql .= "  AND [S_仕入伝票HF].[店舗CD] = :tenpoCode_base ";
            $parameterInfoList->addIntValue('tenpoCode_base', $this->getAspitSession()->workBrcCode());
        }

        //部門
        if ($this->notEmpty($criteria['bumon']) && $criteria['bumon'] <> '') {
            $sql .= <<<SQL_PARTS
  AND EXISTS 
    (SELECT * FROM [M_部門] WITH(NOLOCK) 
     WHERE [M_部門].[企業CD] = [S_仕入伝票HF].[企業CD]
       AND [M_部門].[店舗CD] = [S_仕入伝票HF].[店舗CD]
       AND [M_部門].[部門CD] = [S_仕入伝票HF].[部門CD]
       AND [M_部門].[部門名称] = :bumonName_base
    )
SQL_PARTS;
            $parameterInfoList->addStrValue('bumonName_base', $criteria['bumon']);
        }

        //仕入先
        if ($this->notEmpty($criteria['shiiresaki']) && $criteria['shiiresaki'] <> '0') {
            $sql .= "  AND [S_仕入伝票HF].[仕入先CD] = :shiiresakiCode_base ";
            $parameterInfoList->addIntValue('shiiresakiCode_base', $criteria['shiiresaki']);
        }

        //配送パターン
        if ($this->notEmpty($criteria['shiiresakiDeliveryPattern'])) {
            $sql .= "  AND [S_仕入伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPatternCode_base ";
            $parameterInfoList->addIntValue('shiiresakiDeliveryPatternCode_base', $criteria['shiiresakiDeliveryPattern']);
        }

        //伝票番号
        $denpyoNoCodeList = [];
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE: // 値指定
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= "  AND [S_仕入伝票HF].[企業伝票番号] = :denpyoNoFrom_base ";
                    $parameterInfoList->addIntValue('denpyoNoFrom_base', $criteria['denpyoNoFrom']);
                }
                break;
            case CodeMethod::MULTIPLE: // 複数指定
                if ($this->notEmpty($criteria['denpyoNoList'])) {
                    $denpyoNoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['denpyoNoList']));
                }
                if ($denpyoNoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($denpyoNoCodeList); $idx++) {
                        $parameter = 'denpyoNo_base_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $denpyoNoCodeList[$idx]);
                    }
                    $sql .= "  AND [S_仕入伝票HF].[企業伝票番号] IN (" . implode(',', $parameterList) . ") ";
                }
                break;
            case CodeMethod::RANGE: // 範囲指定
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= "  AND [S_仕入伝票HF].[企業伝票番号] >= :denpyoNoFrom_base ";
                    $parameterInfoList->addIntValue('denpyoNoFrom_base', $criteria['denpyoNoFrom']);
                }
                if ($this->notEmpty($criteria['denpyoNoTo'])) {
                    $sql .= "  AND [S_仕入伝票HF].[企業伝票番号] <= :denpyoNoTo_base ";
                    $parameterInfoList->addIntValue('denpyoNoTo_base', $criteria['denpyoNoTo']);
                }
                break;
        }

        // 摘要
        if ($this->notEmpty($criteria['existsSummary'])) {
            switch ($criteria['existsSummary']) {
                case ExistsFilter::EXISTS: // 有
                    $sql .= "  AND [S_仕入伝票HF].[摘要設定] = 1 ";
                    break;
                case ExistsFilter::NOT_EXISTS: // 無
                    $sql .= "  AND [S_仕入伝票HF].[摘要設定] = 0 ";
                    break;
            }
        }

        //伝票起票
        if ($this->notEmpty($criteria['denpyoDraft'])) {
            switch ($criteria['denpyoDraft']) {
                case '0': // 発注伝票
                    $sql .= "  AND [S_仕入伝票HF].[発注日] > ''";
                    break;
                case '1': // 新規起票伝票
                    $sql .= "  AND ([S_仕入伝票HF].[発注日] = '' OR [S_仕入伝票HF].[発注日] IS NULL)";
                    break;
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->executeSql();
    }


    /**
     * ワークテーブルの登録処理（明細データ）。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $fcmode         FCMode
     * @param string $tenpoKubun     店舗区分
     * @param array  $settingList    設定リスト
     * @param string $baseDate       閉店基点日
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkMeisaiByCriteria(string $createDateTime, array $criteria, string $fcmode, string $tenpoKubun, array $settingList, string $baseDate): int
    {
        // 金額表示の判断
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $denpyoKingaku = '[店舗伝票合計金額]';
            $denpyoUchizeiTax = '[店舗伝票内税消費税金額]';
            $denpyoSotozeiTax = '[店舗伝票外税消費税金額]';
        } else {
            if ($settingList['金額表示可否']) {
                if ($criteria['kingakuDisplayKubun'] === '1') {
                    $denpyoKingaku = '[店舗伝票合計金額]';
                    $denpyoUchizeiTax = '[店舗伝票内税消費税金額]';
                    $denpyoSotozeiTax = '[店舗伝票外税消費税金額]';
                } else {
                    $denpyoKingaku = '[伝票合計金額]';
                    $denpyoUchizeiTax = '[伝票内税消費税金額]';
                    $denpyoSotozeiTax = '[伝票外税消費税金額]';
                }
            } else {
                $denpyoKingaku = '[伝票合計金額]';
                $denpyoUchizeiTax = '[伝票内税消費税金額]';
                $denpyoSotozeiTax = '[伝票外税消費税金額]';
            }
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTS_仕入伝票一覧] 
  ([作成日時]
  ,[AspitID]
  ,[検品区分]
  ,[企業略称]
  ,[企業伝票番号]
  ,[仕入日]
  ,[店舗名称]
  ,[部門名称]
  ,[仕入先略称]
  ,[仕入金額_税抜]
  ,[仕入金額_内税込]
  ,[仕入金額_税込]  
  ,[仕入先伝票番号]
  ,[企業CD]
  ,[備考_仕入伝票]
  ,[備考_売上伝票]
  ,[摘要設定]
  ,[差異ﾌﾗｸﾞ]
  ,[店舗CD]
  ,[部門CD]
  ,[仕入先CD]
  ,[伝票起票区分]
  ,[配送ﾊﾟﾀｰﾝ名称]
  ,[発注書兼納品書番号]
  ,[行番号]
) 
SELECT 
   [WK_伝票HF].[作成日時]
  ,[WK_伝票HF].[AspitID]
  ,[WK_伝票HF].[検品区分]
  ,[M_企業].[企業略称]
  ,[WK_伝票HF].[企業伝票番号]
  ,[WK_伝票HF].[仕入日]
  ,[M_店舗].[店舗名称]
  ,[M_部門].[部門名称]
  ,[M_企業仕入先].[仕入先略称]
  ,CASE WHEN [WK_伝票HF].[精算仕入日] >= LEFT(dbo.fn_GetGetsudoHanni2(LEFT(:reducedTaxRateStartMonth, 7), [M_企業仕入先].[締日], 1), 10)
         THEN CASE [WK_伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * ([WK_伝票HF].{$denpyoKingaku} - [WK_伝票HF].{$denpyoUchizeiTax})
         ELSE null
         END AS [仕入金額_税抜]
  ,CASE WHEN [WK_伝票HF].[精算仕入日] < LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10)
        THEN CASE [WK_伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * [WK_伝票HF].{$denpyoKingaku}
        ELSE null
        END AS [仕入金額_内税込]
  ,CASE [WK_伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * ([WK_伝票HF].{$denpyoKingaku} + [WK_伝票HF].{$denpyoSotozeiTax}) AS [仕入金額_税込]
  ,CASE WHEN (ISNULL([WK_伝票HF].[発注日], '') = '' AND [WK_伝票HF].[仕入先伝票番号] <> 0)
        THEN CONVERT(VARCHAR,[WK_伝票HF].[仕入先伝票番号])
        ELSE ''
        END AS [仕入先伝票番号]      
  ,[WK_伝票HF].[企業CD] 
  ,ISNULL([WK_伝票HF].[備考], '') 
  ,ISNULL(S_売上伝票HF.[備考], '')
  ,[WK_伝票HF].[摘要設定] 
  ,SUM(CASE WHEN [S_仕入伝票MF].[発注数量] * ISNULL(ISNULL([M_業者企業食材_単価].[発注入数], [M_業者企業食材].[発注入数]), 1) <> [S_仕入伝票MF].[仕入数量] 
             THEN 1 
             ELSE 0 
             END) AS [差異ﾌﾗｸﾞ]
  ,[WK_伝票HF].[店舗CD]
  ,[WK_伝票HF].[部門CD]
  ,[WK_伝票HF].[仕入先CD]
  ,CASE WHEN  ISNULL([WK_伝票HF].[発注日], '') = ''
        THEN '新規'
        ELSE '発注'
        END AS [伝票起票]
  ,CASE WHEN [WK_伝票HF].[配送ﾊﾟﾀｰﾝCD] = 0
        THEN '基本配送'
        ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') 
        END AS [配送ﾊﾟﾀｰﾝ名称] 
  ,ISNULL([仕入伝票ｻﾌﾞMF].[発注書兼納品書番号], 0) AS [発注書兼納品書番号]
  ,ROW_NUMBER() OVER (ORDER BY [WK_伝票HF].[企業CD], [WK_伝票HF].[店舗CD], [WK_伝票HF].[部門CD], [WK_伝票HF].[仕入先CD], [WK_伝票HF].[企業伝票番号]) AS [行番号]
FROM [WTS_仕入伝票一覧_伝票HF] AS [WK_伝票HF] WITH(NOLOCK)
  LEFT JOIN [M_企業] WITH(NOLOCK)
         ON [WK_伝票HF].[企業CD] = [M_企業].[企業CD]
  INNER JOIN [M_店舗] WITH(NOLOCK)
          ON [WK_伝票HF].[企業CD] = [M_店舗].[企業CD]
         AND [WK_伝票HF].[店舗CD] = [M_店舗].[店舗CD]
         AND '店舗絞り込み条件'
  LEFT JOIN [M_部門] WITH(NOLOCK)
          ON [WK_伝票HF].[企業CD] = [M_部門].[企業CD] 
         AND [WK_伝票HF].[店舗CD] = [M_部門].[店舗CD] 
         AND [WK_伝票HF].[部門CD] = [M_部門].[部門CD] 
  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
          ON [WK_伝票HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] 
         AND [WK_伝票HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] 
         AND [WK_伝票HF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] 
  LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
          ON [WK_伝票HF].[企業CD] = [M_企業仕入先].[企業CD] 
         AND [WK_伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
  LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
          ON [WK_伝票HF].[企業CD] = [S_売上伝票HF].[企業CD] 
         AND [WK_伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
  LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
          ON [S_仕入伝票MF].[企業CD] = [WK_伝票HF].[企業CD]
         AND [S_仕入伝票MF].[企業伝票番号] = [WK_伝票HF].[企業伝票番号]
  LEFT JOIN M_食材企業単価一覧 WITH(NOLOCK)
          ON [M_食材企業単価一覧].[企業CD] = [WK_伝票HF].[企業CD]
         AND [M_食材企業単価一覧].[企業食材CD] = [S_仕入伝票MF].[企業食材CD]
         AND [M_食材企業単価一覧].[開始日] <= [WK_伝票HF].[仕入日]
         AND [M_食材企業単価一覧].[終了日] > [WK_伝票HF].[仕入日]
  LEFT JOIN [M_食材地区単価一覧] WITH(NOLOCK)
          ON [M_食材地区単価一覧].[企業CD] = [WK_伝票HF].[企業CD]
         AND [M_食材地区単価一覧].[地区CD] = [M_店舗].[地区CD]
         AND [M_食材地区単価一覧].[企業食材CD] = [S_仕入伝票MF].[企業食材CD]
         AND [M_食材地区単価一覧].[開始日] <= [WK_伝票HF].[仕入日]
         AND [M_食材地区単価一覧].[終了日] > [WK_伝票HF].[仕入日]
  LEFT JOIN [M_食材店舗単価一覧] WITH(NOLOCK)
          ON [M_食材店舗単価一覧].[企業CD] = [WK_伝票HF].[企業CD]
         AND [M_食材店舗単価一覧].[店舗CD] = [M_店舗].[店舗CD]
         AND [M_食材店舗単価一覧].[企業食材CD] = [S_仕入伝票MF].[企業食材CD]
         AND [M_食材店舗単価一覧].[開始日] <= [WK_伝票HF].[仕入日]
         AND [M_食材店舗単価一覧].[終了日] > [WK_伝票HF].[仕入日]
  LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
          ON [M_業者企業食材].[食材ID] = ISNULL([M_食材店舗単価一覧].[食材ID], ISNULL([M_食材地区単価一覧].[食材ID], [M_食材企業単価一覧].[食材ID])) 
  LEFT JOIN [M_業者企業食材_単価] WITH(NOLOCK)
          ON [M_業者企業食材_単価].[食材ID] = ISNULL([M_食材店舗単価一覧].[食材ID], ISNULL([M_食材地区単価一覧].[食材ID],[M_食材企業単価一覧].[食材ID])) 
         AND [M_業者企業食材_単価].[食材ID枝番] = ISNULL([M_食材店舗単価一覧].[食材ID枝番],[M_食材地区単価一覧].[食材ID枝番])
  LEFT JOIN ( 
      SELECT
        [企業CD] 
       ,[企業伝票番号] 
       ,MAX([発注書兼納品書番号]) AS [発注書兼納品書番号] 
      FROM [S_仕入伝票ｻﾌﾞMF] WITH(NOLOCK) 
      GROUP BY 
        [企業CD] 
       ,[企業伝票番号] 
  ) [仕入伝票ｻﾌﾞMF] 
          ON [WK_伝票HF].[企業CD] = [仕入伝票ｻﾌﾞMF].[企業CD] 
         AND [WK_伝票HF].[企業伝票番号] = [仕入伝票ｻﾌﾞMF].[企業伝票番号] 
WHERE [WK_伝票HF].[AspitID] = :aspitId
  AND [WK_伝票HF].[作成日時] = :createDateTime

SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('reducedTaxRateStartMonth', $this->selectReducedTaxRateStartDate());

        // 店舗サブクエリの追加
        $search = "AND '店舗絞り込み条件'";
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $replace = 'AND [M_店舗].[企業CD] = :kigyoCode AND [M_店舗].[店舗CD] = :tenpoCode';
            $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
            $parameterInfoList->addIntValue('tenpoCode', $aspitSession->workBrcCode());
        } else {
            $replace = 'AND EXISTS ';
            $replace .= '(SELECT * FROM (' . $this->getSelectedTenpoSubQuery($fcmode, $tenpoKubun, $baseDate, 'subQuery_') . ') AS 抽出店舗';
            $replace .= ' WHERE [M_店舗].[企業CD] = 抽出店舗.企業CD';
            $replace .= ' AND [M_店舗].[店舗CD] = 抽出店舗.店舗CD';
            $replace .= ')';
        }
        $sql = str_replace($search, $replace, $sql);

        // 備考
        if ($this->notEmpty($criteria['existsRemarks'])) {
            switch ($criteria['existsRemarks']) {
                case ExistsFilter::EXISTS: // 有
                    if ($this->notEmpty($criteria['remarksText'])) {
                        // 備考テキスト欄に入力あり
                        switch ($criteria['remarksMethod']) {
                            case NameMethod::FUZZY_SEARCH: // 部分一致
                                $sql .= "  AND (ISNULL([WK_伝票HF].[備考], '') LIKE :remarksText_01 OR ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText_02) ";
                                $remarksTextLike = $this->formatToFuzzySearch($criteria['remarksText']);
                                $parameterInfoList->addStrValue('remarksText_01', $remarksTextLike);
                                $parameterInfoList->addStrValue('remarksText_02', $remarksTextLike);
                                break;
                            case NameMethod::EXACT_MATCH: // 完全一致
                                $sql .= "  AND (ISNULL([WK_伝票HF].[備考], '') = :remarksText_01 OR ISNULL([S_売上伝票HF].[備考], '') = :remarksText_02) ";
                                $parameterInfoList->addStrValue('remarksText_01', $criteria['remarksText']);
                                $parameterInfoList->addStrValue('remarksText_02', $criteria['remarksText']);
                                break;
                            case NameMethod::FORWARD_MATCH: // 前方一致
                                $sql .= "  AND (ISNULL([WK_伝票HF].[備考], '') LIKE :remarksText_01 OR ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText_02) ";
                                $remarksTextLike = $this->formatToForwardMatch($criteria['remarksText']);
                                $parameterInfoList->addStrValue('remarksText_01', $remarksTextLike);
                                $parameterInfoList->addStrValue('remarksText_02', $remarksTextLike);
                                break;
                            case NameMethod::BACKWARD_MATCH: // 後方一致
                                $sql .= "  AND (ISNULL([WK_伝票HF].[備考], '') LIKE :remarksText_01 OR ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText_02) ";
                                $remarksTextLike = $this->formatToBackwardMatch($criteria['remarksText']);
                                $parameterInfoList->addStrValue('remarksText_01', $remarksTextLike);
                                $parameterInfoList->addStrValue('remarksText_02', $remarksTextLike);
                                break;
                        }
                    } else {
                        // 備考テキスト欄に入力なし
                        $sql .= "  AND (ISNULL([WK_伝票HF].[備考], '') <> '' OR ISNULL([S_売上伝票HF].[備考], '') <> '') ";
                    }
                    break;
                case  ExistsFilter::NOT_EXISTS: // 無
                    $sql .= "  AND (ISNULL([WK_伝票HF].[備考], '') = '' AND ISNULL([S_売上伝票HF].[備考], '') = '') ";
                    break;
            }
        }

        // 発注書兼納品書番号
        if ($this->notEmpty($criteria['hacchuNouhinNoMethod'])) {
            if (($criteria['hacchuNouhinNoMethod'] === CodeMethod::VALUE && $this->notEmpty($criteria['hacchuNouhinNo']))
                || ($criteria['hacchuNouhinNoMethod'] === CodeMethod::MULTIPLE && $this->notEmpty($criteria['hacchuNouhinNoList']))) {

                $hacchuSearch = /** @lang text */
                    <<<SQLPARTS
  AND EXISTS (
        SELECT 'X'
        FROM [S_仕入伝票ｻﾌﾞMF]
        WHERE
SQLPARTS;

                switch ($criteria['hacchuNouhinNoMethod']) {
                    case CodeMethod::VALUE: // 値指定
                        if ($this->notEmpty($criteria['hacchuNouhinNo'])) {
                            $hacchuSearch .= " [S_仕入伝票ｻﾌﾞMF].[発注書兼納品書番号] = :hacchuNouhinNo AND ";
                            $parameterInfoList->addIntValue('hacchuNouhinNo', $criteria['hacchuNouhinNo']);
                        }
                        break;
                    case CodeMethod::MULTIPLE: // 複数指定
                        $hacchuNouhinNoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['hacchuNouhinNoList']));
                        $parameterList = [];
                        for ($idx = 0; $idx < count($hacchuNouhinNoCodeList); $idx++) {
                            $parameter = 'hacchuNouhinNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addIntValue($parameter, $hacchuNouhinNoCodeList[$idx]);
                        }
                        $hacchuSearch .= " [S_仕入伝票ｻﾌﾞMF].[発注書兼納品書番号] IN (" . implode(',', $parameterList) . ") AND ";
                        break;
                }

                $hacchuSearch .= /** @lang text */
                    <<<SQLPARTS
              [WK_伝票HF].[企業CD] = [S_仕入伝票ｻﾌﾞMF].[企業CD]
          AND [WK_伝票HF].[企業伝票番号] = [S_仕入伝票ｻﾌﾞMF].[企業伝票番号]                
  )
        
SQLPARTS;
                $sql .= $hacchuSearch;
            }
        }

        $sql .= /** @lang text */
            <<<SQLPARTS

GROUP BY
  [WK_伝票HF].[検品区分]
 ,[M_企業].[企業略称]
 ,[WK_伝票HF].[企業伝票番号]
 ,[WK_伝票HF].[仕入日]
 ,[WK_伝票HF].[精算仕入日]
 ,[M_店舗].[店舗名称]
 ,[M_部門].[部門名称]
 ,[M_企業仕入先].[仕入先略称]
 ,[M_企業仕入先].[締日]
 ,[M_企業仕入先].[消費税計算方法切替月度]
 ,[WK_伝票HF].[伝票区分]
 ,[WK_伝票HF].[伝票合計金額]
 ,[WK_伝票HF].[伝票内税消費税金額]
 ,[WK_伝票HF].[伝票外税消費税金額] 
 ,[WK_伝票HF].[店舗伝票合計金額]
 ,[WK_伝票HF].[店舗伝票内税消費税金額]
 ,[WK_伝票HF].[店舗伝票外税消費税金額]
 ,[WK_伝票HF].[発注日]
 ,[WK_伝票HF].[仕入先伝票番号]
 ,[WK_伝票HF].[企業CD] 
 ,[WK_伝票HF].[備考]
 ,[S_売上伝票HF].[備考]
 ,[WK_伝票HF].[摘要設定] 
 ,[WK_伝票HF].[店舗CD]
 ,[WK_伝票HF].[部門CD] 
 ,[WK_伝票HF].[仕入先CD] 
 ,CASE WHEN [WK_伝票HF].[配送ﾊﾟﾀｰﾝCD] = 0 
       THEN '基本配送'
       ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '') END
 ,[仕入伝票ｻﾌﾞMF].[発注書兼納品書番号]
 ,[WK_伝票HF].[AspitID]
 ,[WK_伝票HF].[作成日時]
 
SQLPARTS;

        //発注差異
        if ($this->notEmpty($criteria['hacchuDifference'])) {
            $hacchuDifferenceCount = " SUM(CASE WHEN [S_仕入伝票MF].[発注数量] * ISNULL(ISNULL([M_業者企業食材_単価].[発注入数], [M_業者企業食材].[発注入数]), 1) <> [S_仕入伝票MF].[仕入数量] THEN 1 ELSE 0 END)";
            switch ($criteria['hacchuDifference']) {
                case ExistsFilter::EXISTS: // 有
                    $sql .= " HAVING {$hacchuDifferenceCount} > 0";
                    break;
                case ExistsFilter::NOT_EXISTS: // 無
                    $sql .= " HAVING {$hacchuDifferenceCount} = 0";
                    break;
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            $this->bindSelectedTenpoValue($stmt, $fcmode, $tenpoKubun, $createDateTime, 'subQuery_');
        }
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 画面表示用のレコードを取得。
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
 FROM [WTS_仕入伝票一覧] WITH(NOLOCK)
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
  [検品区分]
 ,[差異ﾌﾗｸﾞ]
 ,[伝票起票区分]
 ,[企業略称]
 ,[摘要設定]
 ,[発注書兼納品書番号]
 ,[企業伝票番号]
 ,[仕入金額_税抜]
 ,[仕入金額_内税込]
 ,[仕入金額_税込]
 ,[仕入日]
 ,[店舗名称]
 ,[部門名称]
 ,[仕入先略称]
 ,[配送ﾊﾟﾀｰﾝ名称]
 ,[仕入先伝票番号]
 ,[企業CD]
 ,[備考_仕入伝票]
 ,[備考_売上伝票]
 ,[行番号]
FROM [WTS_仕入伝票一覧] WITH(NOLOCK)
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
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }

    /**
     * 軽減税率開始日の取得
     *
     * @return string 軽減税率開始日
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectReducedTaxRateStartDate(): string
    {
        $dao = new MControlDao($this->info);
        $data = $dao->selectData();
        return $data['軽減税率開始日'];
    }
}
