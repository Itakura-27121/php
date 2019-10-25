<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;


/**
 * 「買掛元帳（FC）」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 */
class Tkr041Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 必須マスタの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return string 存在しないリストの名称
     * @throws AspitException DBエラー発生時
     */
    function selectNotExistsListName(array $criteria): string
    {
        $notExistsListName = '';
        //-->企業リストの存在チェック
        $selectboxKigyoDao = new SelectboxKigyoDao($this->info);
        if (!$selectboxKigyoDao->selectExistList($criteria)) {
            $notExistsListName = '企業';
        }
        //-->仕入先リストの存在チェック
        $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this->info);
        if (!$selectboxShiiresakiDao->selectExistList($criteria)) {
            $notExistsListName = '仕入先';
        }
        //チェックOK
        return $notExistsListName;
    }

    /**
     * 企業情報の取得処理。
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectItemKigyo(): array
    {
        $kigyoDao = new MKigyoDao($this->info);
        try {
            return $kigyoDao->selectByKigyoCode($this->getAspitSession()->workComCode());
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
        }
    }

    /**
     * 企業、仕入先企業情報の取得
     *
     * @param string $kigyoCode   企業CD
     * @param string $oneMonthAgo システム日付の一ヶ月前
     * @param string $getsudoFlg  月度フラグ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectItemKigyoShiire(string $kigyoCode, string $oneMonthAgo, string $getsudoFlg): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    企業CD,
    仕入先CD,
    企業締日,
    仕入先締日,
    締年月,
    [dbo].fn_GetGetsudo(:oneMonthAgo1, 企業締日, :getsudoFlg1) AS 選択企業月度,
    [dbo].fn_GetGetsudoHanni2(:oneMonthAgo2, 企業締日, :getsudoFlg2) AS 選択企業月度範囲,
    ISNULL(締年月, [dbo].fn_GetGetsudo(:oneMonthAgo3, 仕入先締日, :getsudoFlg3)) AS 選択仕入先企業月度,
    CASE
        WHEN 締年月 IS NULL THEN [dbo].fn_GetGetsudoHanni2(:oneMonthAgo4, 仕入先締日, :getsudoFlg4)
        ELSE [dbo].fn_GetGetsudoHanni2(締年月, 仕入先締日, :getsudoFlg5)
    END AS 選択仕入先企業月度範囲
FROM
    (
        SELECT
            M_企業.企業CD,
            M_仕入先.仕入先CD,
            M_企業.締日 AS 企業締日,
            M_企業仕入先.締日 AS 仕入先締日,
            LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, MAX買掛.締年月 + '/01'), 111), 7) AS 締年月
        FROM
            M_店舗 WITH(NOLOCK)
            LEFT JOIN
                M_企業 WITH(NOLOCK)
            ON  M_店舗.企業CD = M_企業.企業CD
            LEFT JOIN
                M_店舗仕入先選択 WITH(NOLOCK)
            ON  M_店舗.企業CD = M_店舗仕入先選択.企業CD
            AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD
            LEFT JOIN
                M_企業仕入先 WITH(NOLOCK)
            ON  M_店舗仕入先選択.企業CD = M_企業仕入先.企業CD
            AND M_店舗仕入先選択.仕入先CD = M_企業仕入先.仕入先CD
            LEFT JOIN
                M_仕入先 WITH(NOLOCK)
            ON  M_店舗仕入先選択.仕入先CD = M_仕入先.仕入先CD
            LEFT JOIN
                (
                    SELECT
                        企業CD,
                        仕入先CD,
                        LEFT(MAX(買掛締年月日), 7) AS 締年月
                    FROM
                        S_買掛締F WITH(NOLOCK)
                    GROUP BY
                        企業CD,
                        仕入先CD
                ) MAX買掛
            ON  M_店舗仕入先選択.企業CD = MAX買掛.企業CD
            AND M_店舗仕入先選択.仕入先CD = MAX買掛.仕入先CD
        WHERE
            M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode
        GROUP BY
            M_企業.企業CD,
            M_仕入先.仕入先CD,
            M_企業.締日,
            M_企業仕入先.締日,
            MAX買掛.締年月
    ) AS 抽出企業
ORDER BY
    企業CD,
    仕入先CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('oneMonthAgo1', $oneMonthAgo);
        $stmt->bindStrValue('oneMonthAgo2', $oneMonthAgo);
        $stmt->bindStrValue('oneMonthAgo3', $oneMonthAgo);
        $stmt->bindStrValue('oneMonthAgo4', $oneMonthAgo);
        $stmt->bindStrValue('getsudoFlg1', $getsudoFlg);
        $stmt->bindStrValue('getsudoFlg2', $getsudoFlg);
        $stmt->bindStrValue('getsudoFlg3', $getsudoFlg);
        $stmt->bindStrValue('getsudoFlg4', $getsudoFlg);
        $stmt->bindStrValue('getsudoFlg5', $getsudoFlg);
        return $stmt->selectArrayData();
    }
//endregion

//region previewメソッドで利用するメソッド群
    /**
     * [L_プレビュードログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];

        //対象日
        if ($requestData['targetDateMethod'] === '0') {
            $targetDateOutputText = $requestData['targetGetsudo_Y'] . '/' . $requestData['targetGetsudo_M'];
        } else {
            $stringTargetDateFrom = $requestData['targetDateFrom_Y'] . '/' . $requestData['targetDateFrom_M'] . '/' . $requestData['targetDateFrom_D'];
            $stringTargetDateTo = $requestData['targetDateTo_Y'] . '/' . $requestData['targetDateTo_M'] . '/' . $requestData['targetDateTo_D'];
            $targetDateOutputText = $stringTargetDateFrom . ' ～ ' . $stringTargetDateTo;
        }
        $criteriaList[] = ['name' => '対象日', 'value' => $targetDateOutputText];

        //企業名
        $dataCount = count($requestData['kigyo']);
        if ($dataCount === 1) {
            $kigyoOutputText = $requestData['kigyoFirstSelected'];
        } else {
            $kigyoOutputText = $requestData['kigyoFirstSelected'] . ' 他' . ($dataCount - 1) . '企業';
        }
        $criteriaList[] = ['name' => '企業名', 'value' => $kigyoOutputText];

        //仕入先名
        $dataCount = count($requestData['shiiresaki']);
        if ($dataCount === 1) {
            $shiiresakiOutputText = $requestData['shiiresakiFirstSelected'];
        } else {
            $shiiresakiOutputText = $requestData['shiiresakiFirstSelected'] . ' 他' . ($dataCount - 1) . '仕入先';
        }
        $criteriaList[] = ['name' => '仕入先名', 'value' => $shiiresakiOutputText];

        //明細出力内容
        $meisaiOutputContentsMethodList = ['4' => '伝票合計', '5' => '伝票明細'];
        $criteriaList[] = [
            'name'  => '明細出力内容',
            'value' => $meisaiOutputContentsMethodList[$requestData['meisaiOutputContentsMethod']]
        ];

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [W_バッチ連携抽出条件] 作成処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面引継値
     * @param string $fcmode         FCMode
     * @param string $tenpoKubun     抽出店舗区分
     * @param string $baseDate       閉店基点日(yyyy/MM/dd)
     * @return int 登録件数
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime, array $requestData, string $fcmode, string $tenpoKubun, string $baseDate): int
    {
        $result = 0;
        $aspitSession = $this->getAspitSession();
        $criteria = [
            'fcmode'     => $fcmode,
            'tenpoKubun' => $tenpoKubun,
            'baseDate'   => $baseDate,
            'kigyoCode'  => $requestData['kigyo'],
        ];
        //帳票設定の取得
        $configurePdfDao = new ConfigurePdfDao($this->info);
        $configurePdf = $configurePdfDao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);
        //対象日
        if ($requestData['targetDateMethod'] === '0') {
            //月度指定
            $targetGetsudo = $requestData['targetGetsudo'];
            $targetDateFrom = '';
            $targetDateTo = '';
        } else {
            //範囲指定
            $targetGetsudo = '';
            $targetDateFrom = $requestData['targetDateFrom'];
            $targetDateTo = $requestData['targetDateTo'];
        }

        //・[W_バッチ連携抽出条件]
        $optionCriteria = [
            'formatPage'     => $configurePdf['formatPage'],
            'formatDate'     => $configurePdf['formatDate'],
            'formatTime'     => $configurePdf['formatTime'],
            'kigyoCode'      => $requestData['kigyo'],
            'outputContents' => $requestData['meisaiOutputContentsMethod'],
            'targetGetsudo'  => $targetGetsudo,
        ];
        $batchCriteriaDao = new WBatchCriteriaDao($this->info);
        $result += $batchCriteriaDao->insertCriteria($createDateTime, $targetDateFrom, $targetDateTo, $optionCriteria);

        //・[W_バッチ連携抽出条件_選択仕入先]
        $result += $batchCriteriaDao->insertCriteria_Shiiresaki($createDateTime, $requestData['shiiresaki'], $criteria);

        return $result;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

//endregion

//region waitPreviewメソッドで利用するメソッド群
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectPreviewStatus($shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public
    function updatePreviewLogStatus_ProcessingToFailed($shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }

//endregion

//region loadHistoryLayerメソッドでで利用するメソッド群
    /**
     * [L_プレビューログF] の取得処理。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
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
    public
    function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * M_企業仕入先.消費税計算方法切替月度がM_ｺﾝﾄﾛｰﾙ.軽減税率開始日の年月以外の仕入先が存在するかどうかの判定
     *
     * @return bool true:存在 , false:非存在
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFlgCalcGetsudoChangedShiiresaki(): bool
    {
        $this->logger->debug('Tjf041Dao->selectExistFlgCalcGetsudoChangedShiiresaki：M_企業仕入先.消費税計算方法切替月度の取得・判定');
        //SQL構築
        $sql = <<<SQL
SELECT * 
FROM M_企業仕入先 
INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) 
ON ID = 1
WHERE EXISTS ( 
    SELECT * 
     FROM [M_店舗] WITH (NOLOCK) 
    WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :kigyoCode
      AND [M_店舗].[企業CD] = [M_企業仕入先].[企業CD] 
  ) 
  AND [消費税計算方法切替月度] <> LEFT(M_ｺﾝﾄﾛｰﾙ.[軽減税率開始日],7)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

//endregion
}
