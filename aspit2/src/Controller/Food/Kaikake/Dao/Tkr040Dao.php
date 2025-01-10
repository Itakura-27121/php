<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxChikuDao;
use App\Controller\Food\Api\Dao\SelectboxGyotaiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「買掛元帳」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 * @version  Rev 20.9.10  No.190 help-5898 買掛元帳の前回繰越金額について 閉店店舗の出力に対応 by 鈴木
 * @version  Rev 23.6.22  V2A9-464 適格請求書事業者管理機能の追加（s-1213） by 吉田
 * @version  Rev 24.12.17  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by 吉田
 */
class Tkr040Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * 企業情報の取得処理。
     *
     * @return array
     * @throws AspitException DBエラー発生時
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
     * 必須マスタの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return string 存在しないリストの名称
     * @throws AspitException DBエラー発生時
     */
    function selectNotExistsListName(array $criteria): string
    {
        //-->店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this->info);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            return '店舗';
        }
        //-->仕入先リストの存在チェック
        $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this->info);
        if (!$selectboxShiiresakiDao->selectExistList($criteria)) {
            return '仕入先';
        }
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //-->業態マスタの存在チェック
            $selectboxGyotaiDao = new SelectboxGyotaiDao($this->info);
            if (!$selectboxGyotaiDao->selectExistList($criteria)) {
                return '業態';
            }
            //-->地区マスタの存在チェック
            $selectboxChikuDao = new SelectboxChikuDao($this->info);
            if (!$selectboxChikuDao->selectExistList($criteria)) {
                return '地区';
            }
        }
        //チェックOK
        return '';
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        $this->logger->debug('Tjf040Dao->selectSettingList：設定リストの取得');
        //初期化
        $settingList = [
            'existUseTenpoTanka' => '0',
        ];
        //本部ユーザの場合、店舗単価を使用する店舗の存在をチェック
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {

            //SQL構築
            $sql = <<<SQL
SELECT *
FROM [M_店舗] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [FC区分] = 1
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

            if ($stmt->selectExistData()) {
                $settingList['existUseTenpoTanka'] = "1";
            }
        }
        return $settingList;
    }
    //endregion

    //region previewメソッドでの利用を想定したメソッド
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
        $isTenpo = $aspitSession->workUserType() === UserType::TENPO;
        if ($isTenpo) {
            $existsTenpoFilter = true;
        } else {
            $existsTenpoFilter = false;
            if ($requestData['tenpo'] && !in_array('0', $requestData['tenpo'])) {
                $existsTenpoFilter = true;
            } else if ($requestData['gyotai'] && !in_array('0', $requestData['gyotai'])) {
                $existsTenpoFilter = true;
            } else if ($requestData['chiku'] && !in_array('0', $requestData['chiku'])) {
                $existsTenpoFilter = true;
            }
        }
        $criteria = [
            'fcmode'              => $fcmode,
            'tenpoKubun'          => $tenpoKubun,
            'baseDate'            => $baseDate,
            'flagRefineOnlyKigyo' => 1,
            'kigyoCode'           => $aspitSession->workComCode(),
            'tenpoCode'           => $aspitSession->workBrcCode(),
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
            'formatPage'          => $configurePdf['formatPage'],
            'formatDate'          => $configurePdf['formatDate'],
            'formatTime'          => $configurePdf['formatTime'],
            'outputContents'      => $requestData['meisaiOutputContentsMethod'],
            'displayGyotai'       => $requestData['subtotalGyotaiCheckBox'],
            'displayChiku'        => $requestData['subtotalChikuCheckBox'],
            'displayTenpo'        => $requestData['subtotalTenpoCheckBox'],
            'displayBumon'        => $requestData['subtotalBumonCheckBox'],
            'displayEigyousho'    => $requestData['subtotalEigyoushoCheckBox'],
            'displayKamoku'       => $requestData['subtotalKamokuCheckBox'],
            'displayDenpyo'       => $requestData['subtotalDenpyoCheckBox'],
            'kingakuDisplayKubun' => $requestData['kingakuDisplayKubun'],
            'targetGetsudo'       => $targetGetsudo,
            'isTenpo'             => $isTenpo ? '1' : '0',
            'existsTenpoFilter'   => $existsTenpoFilter ? '1' : '0',
        ];
        $batchCriteriaDao = new WBatchCriteriaDao($this->info);
        $result += $batchCriteriaDao->insertCriteria($createDateTime, $targetDateFrom, $targetDateTo, $optionCriteria);

        //・[W_バッチ連携抽出条件_選択仕入先]
        $result += $batchCriteriaDao->insertCriteria_Shiiresaki($createDateTime, $requestData['shiiresaki'], $criteria);

        if (!$isTenpo) {
            //・[W_バッチ連携抽出条件_選択店舗]
            $pkeyList = [];
            foreach ($requestData['tenpo'] as $code) {
                if ($code !== '0') {
                    $kigyoCode = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                    $tenpoCode = str_pad($code, 4, '0', STR_PAD_LEFT);
                    $pkeyList[] = $kigyoCode . $tenpoCode;
                } else {
                    $pkeyList[] = '0';
                }
            }
            $result += $batchCriteriaDao->insertCriteria_Tenpo($createDateTime, $fcmode, $tenpoKubun, '', $pkeyList);

            //・[W_バッチ連携抽出条件_選択業態]
            $pkeyList = [];
            foreach ($requestData['gyotai'] as $code) {
                if ($code !== '0') {
                    $kigyoCode = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                    $gyotaiCode = str_pad($code, 4, '0', STR_PAD_LEFT);
                    $pkeyList[] = $kigyoCode . $gyotaiCode;
                } else {
                    $pkeyList[] = '0';
                }
            }
            $result += $batchCriteriaDao->insertCriteria_Gyotai($createDateTime, $pkeyList, $criteria);

            //・[W_バッチ連携抽出条件_選択業態]
            $pkeyList = [];
            foreach ($requestData['chiku'] as $code) {
                if ($code !== '0') {
                    $kigyoCode = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                    $chikuCode = str_pad($code, 4, '0', STR_PAD_LEFT);
                    $pkeyList[] = $kigyoCode . $chikuCode;
                } else {
                    $pkeyList[] = '0';
                }
            }
            $result += $batchCriteriaDao->insertCriteria_Chiku($createDateTime, $pkeyList, $criteria);
        }
        return $result;
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $kingakuDisplayKubunList = ['0' => '本部金額', '1' => '店舗金額'];
        $meisaiOutputContentsMethodList = ['1' => '店舗合計', '2' => '部門合計', '3' => '仕入先合計', '7' => '仕入先合計（適格請求書事業者表示有）', '8' => '営業所合計', '4' => '伝票合計（店舗部門順）', '9' => '伝票合計（仕入先営業所順）', '5' => '伝票明細（店舗部門順）', '10' => '伝票明細（仕入先営業所順）', '6' => '科目合計'];

        //対象日
        if ($requestData['targetDateMethod'] === '0') {
            $targetDateOutputText = $requestData['targetGetsudo_Y'] . '/' . $requestData['targetGetsudo_M'];
        } else {
            $stringTargetDateFrom = $requestData['targetDateFrom_Y'] . '/' . $requestData['targetDateFrom_M'] . '/' . $requestData['targetDateFrom_D'];
            $stringTargetDateTo = $requestData['targetDateTo_Y'] . '/' . $requestData['targetDateTo_M'] . '/' . $requestData['targetDateTo_D'];
            $targetDateOutputText = $stringTargetDateFrom . ' ～ ' . $stringTargetDateTo;
        }
        $criteriaList[] = ['name' => '対象日', 'value' => $targetDateOutputText];

        //仕入先名
        $dataCount = count($requestData['shiiresaki']);
        if ($dataCount === 1) {
            $shiiresakiOutputText = $requestData['shiiresakiFirstSelected'];
        } else {
            $shiiresakiOutputText = $requestData['shiiresakiFirstSelected'] . ' 他' . ($dataCount - 1) . '仕入先';
        }
        $criteriaList[] = ['name' => '仕入先名', 'value' => $shiiresakiOutputText];

        //小計表示
        $subtotalList[] = '';
        if ($requestData['subtotalGyotaiCheckBox']) {
            $subtotalList[] = '業態';
        }
        if ($requestData['subtotalChikuCheckBox']) {
            $subtotalList[] = '地区';
        }
        if ($requestData['subtotalTenpoCheckBox']) {
            $subtotalList[] = '店舗';
        }
        if ($requestData['subtotalBumonCheckBox']) {
            $subtotalList[] = '部門';
        }
        if ($requestData['subtotalEigyoushoCheckBox']) {
            $subtotalList[] = '営業所';
        }
        if ($requestData['subtotalKamokuCheckBox']) {
            $subtotalList[] = '科目';
        }
        if ($requestData['subtotalDenpyoCheckBox']) {
            $subtotalList[] = '伝票';
        }
        $subtotalOutputText = implode(' ', $subtotalList);

        if (!$settingList['isTenpo']) {
            //店舗名
            $dataCount = count($requestData['tenpo']);

            if ($dataCount === 1) {
                $tenpoOutputText = $requestData['tenpoFirstSelected'];
            } else {
                $tenpoOutputText = $requestData['tenpoFirstSelected'] . ' 他' . ($dataCount - 1) . '店舗';
            }
            $criteriaList[] = ['name' => '店舗名', 'value' => $tenpoOutputText];

            //業態名
            $dataCount = count($requestData['gyotai']);
            if ($dataCount === 1) {
                $gyotaiOutputText = $requestData['gyotaiFirstSelected'];
            } else {
                $gyotaiOutputText = $requestData['gyotaiFirstSelected'] . ' 他' . ($dataCount - 1) . '業態';
            }
            $criteriaList[] = ['name' => '業態名', 'value' => $gyotaiOutputText];

            //地区名
            $dataCount = count($requestData['chiku']);
            if ($dataCount === 1) {
                $chikuOutputText = $requestData['chikuFirstSelected'];
            } else {
                $chikuOutputText = $requestData['chikuFirstSelected'] . ' 他' . ($dataCount - 1) . '地区';
            }
            $criteriaList[] = ['name' => '地区名', 'value' => $chikuOutputText];

            $criteriaList[] = ['name' => '明細出力内容', 'value' => $meisaiOutputContentsMethodList[$requestData['meisaiOutputContentsMethod']]];
            $criteriaList[] = ['name' => '小計表示', 'value' => $subtotalOutputText];

            if ((!$settingList['isTenpo']) && ($settingList['existUseTenpoTanka'] === '1')) {
                $criteriaList[] = ['name' => '金額表示', 'value' => $kingakuDisplayKubunList[$requestData['kingakuDisplayKubun']]];
            }
        } else {
            $criteriaList[] = ['name' => '明細出力内容', 'value' => $meisaiOutputContentsMethodList[$requestData['meisaiOutputContentsMethod']]];
            $criteriaList[] = ['name' => '小計表示', 'value' => $subtotalOutputText];
        }

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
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

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus($shoriId): string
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
    public function updatePreviewLogStatus_ProcessingToFailed($shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF] の取得処理。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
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
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * M_企業仕入先.消費税計算方法切替月度がM_ｺﾝﾄﾛｰﾙ.軽減税率開始日の年月以外の仕入先が存在するかどうかの判定
     *
     * @return bool true:存在 , false:非存在
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFlgCalcGetsudoChangedShiiresaki(): bool
    {
        $this->logger->debug('Tjf040Dao->selectExistFlgCalcGetsudoChangedShiiresaki：M_企業仕入先.消費税計算方法切替月度の取得・判定');
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_企業仕入先] WITH(NOLOCK)
INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
ON ID = 1
WHERE [企業CD] = :kigyoCode
AND [消費税計算方法切替月度] <> LEFT(M_ｺﾝﾄﾛｰﾙ.[軽減税率開始日],7)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    //endregion
}
