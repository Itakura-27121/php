<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use Exception;

/**
 * 「変形労働パターン設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 23.7.14  V2A9-753 残業時間算出の整合性向上の改修(s-1249) by 吉田
 * @version  Rev 23.10.30 V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 松本
 */
class Tmfl21Dao extends BaseKintaiDao
{
    //処理モード
    /** @var string 処理モード：登録 */
    const EXEC_MODE_INSERT = '1';
    /** @var string 処理モード：更新 */
    const EXEC_MODE_UPDATE = '2';
    /** @var string 処理モード：削除 */
    const EXEC_MODE_DELETE = '9';

    //変形労働種別
    /** @var string 変形労働種別：変形労働なし */
    const CHANGE_WORK_TYPE_NONE = '1';
    /** @var string 変形労働種別：週変形 */
    const CHANGE_WORK_TYPE_WEEK = '2';
    /** @var string 変形労働種別：月変形 */
    const CHANGE_WORK_TYPE_MONTH = '3';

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
     * [M_変形労働ﾊﾟﾀｰﾝ]のリストを取得
     *
     * @param array      $requestData 検索条件
     * @param PagingItem $pagingItem  ページングデータ
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternPagingData(array $requestData, PagingItem $pagingItem)
    {
        $sql = <<<SQL
SELECT
  企業CD
  , 変形労働ﾊﾟﾀｰﾝCD
  , 変形労働ﾊﾟﾀｰﾝ名称
FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode_1
  AND 変形労働ﾊﾟﾀｰﾝCD = 0
UNION ALL
SELECT
  企業CD
  , 変形労働ﾊﾟﾀｰﾝCD
  , 変形労働ﾊﾟﾀｰﾝ名称
FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode_2
  AND 変形労働ﾊﾟﾀｰﾝCD <> 0
SQL;

        switch ($requestData['patternCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $sql .= ' AND 変形労働ﾊﾟﾀｰﾝCD = :patternCodeFrom';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $sql .= ' AND 変形労働ﾊﾟﾀｰﾝCD >= :patternCodeFrom';
                }
                if ($this->notEmpty($requestData['patternCodeTo'])) {
                    $sql .= ' AND 変形労働ﾊﾟﾀｰﾝCD <= :patternCodeTo';
                }
                break;
        }
        if ($requestData['patternName'] !== '') {
            if ($requestData['patternNameMethod'] === NameMethod::EXACT_MATCH) {
                //パターン名称：完全一致
                $sql .= ' AND 変形労働ﾊﾟﾀｰﾝ名称 = :patternName';
            } else {
                $sql .= ' AND 変形労働ﾊﾟﾀｰﾝ名称 LIKE :patternName';
            }
        }
        $sql .= ' ORDER BY 変形労働ﾊﾟﾀｰﾝCD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        switch ($requestData['patternCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $stmt->bindIntValue('patternCodeFrom', $requestData['patternCodeFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $stmt->bindIntValue('patternCodeFrom', $requestData['patternCodeFrom']);
                }
                if ($this->notEmpty($requestData['patternCodeTo'])) {
                    $stmt->bindIntValue('patternCodeTo', $requestData['patternCodeTo']);
                }
                break;
        }
        if ($requestData['patternName'] !== '') {
            switch ($requestData['patternNameMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    //パターン名称：部分一致
                    $stmt->bindStrValue('patternName', $this->formatToFuzzySearch($requestData['patternName']));
                    break;
                case NameMethod::EXACT_MATCH:
                    //パターン名称：完全一致
                    $stmt->bindStrValue('patternName', $requestData['patternName']);
                    break;
                case NameMethod::FORWARD_MATCH:
                    //パターン名称：前方一致
                    $stmt->bindStrValue('patternName', $this->formatToForwardMatch($requestData['patternName']));
                    break;
                case NameMethod::BACKWARD_MATCH:
                    //パターン名称：後方一致
                    $stmt->bindStrValue('patternName', $this->formatToBackwardMatch($requestData['patternName']));
                    break;
            }
        }
        return $stmt->selectPageData($pagingItem);
    }

    /**
     * 変形労働パターン設定データを取得する
     * [M_変形労働基本設定]と[M_変形労働ﾊﾟﾀｰﾝ]のデータを返却する
     *
     * @param array $requestData
     * @return array
     * @throws AspitNoRecordException
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectChangeWorkSetting(array $requestData)
    {
        //[M_変形労働基本設定]を取得
        $changeWorkMaster = $this->selectChangeWorkMaster();
        if ($requestData['execMode'] !== self::EXEC_MODE_INSERT) {
            //[M_変形労働ﾊﾟﾀｰﾝ]を取得（選択データ）
            $settingData = $this->selectChangeWorkSettingFromMaster($this->getAspitSession()->workComCode(), $requestData['selectedPatternCode']);
        } else {
            if ($changeWorkMaster['変形労働種別'] === self::CHANGE_WORK_TYPE_NONE) {
                //標準設定を取得
                $changeWorkType = '0';
            } else {
                $changeWorkType = $changeWorkMaster['変形労働種別'];
            }
            //[MNT_変形労働設定]を取得（変形労働種別から）
            $settingData = $this->selectChangeWorkSettingFromLimit($changeWorkType);
            $settingData = $settingData + ['桁数' => '0'];
            $settingData = $settingData + ['端数処理' => '2'];
            //企業基本設定存在確認
            $existsKigyoBasePattern = $this->selectExistsKigyoBasePattern();
            $settingData = $settingData + ['existsKigyoBasePattern' => $existsKigyoBasePattern];
        }

        return $changeWorkMaster + $settingData;
    }

    /**
     * [M_変形労働基本設定]を取得
     * ※データがない場合は初期値を設定して返却
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectChangeWorkMaster()
    {
        $sql = <<<SQL
SELECT 変形労働種別
FROM M_変形労働基本設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;

        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $ret = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $ret = [
                '変形労働種別' => '0',
            ];
        }

        return $ret;
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]を取得
     *
     * @param string $kigyoCode   企業CD
     * @param string $patternCode パターンCD
     * @return array
     * @throws AspitNoRecordException
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectChangeWorkSettingFromMaster(string $kigyoCode, string $patternCode)
    {
        $sql = <<<SQL
SELECT
  変形労働ﾊﾟﾀｰﾝCD
  , 変形労働ﾊﾟﾀｰﾝ名称
  , 日労働時間
  , 日労働時間PA
  , 週労働時間
  , 週労働時間PA
  , 月換算用労働時間
  , 月換算用労働時間PA
  , 日労働時間留学生
  , 週労働時間留学生
  , 桁数
  , 端数処理
FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 変形労働ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('patternCode', $patternCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [MNT_変形労働設定]から変形詳細ﾊﾟﾀｰﾝ情報を取得
     *
     * @param string $changeWorkType 変形労働種別
     * @return array
     * @throws AspitNoRecordException
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectChangeWorkSettingFromLimit(string $changeWorkType)
    {
        $sql = <<<SQL
SELECT
  日労働時間
  , 日労働時間PA
  , 週労働時間
  , 週労働時間PA
  , 月換算用労働時間
  , 月換算用労働時間PA
  , 日労働時間留学生
  , 週労働時間留学生
FROM MNT_変形労働設定 WITH (NOLOCK)
WHERE
  変形労働種別 = :changeWorkType
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('changeWorkType', $changeWorkType);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]に企業の基本設定があるか判定
     *
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistsKigyoBasePattern()
    {
        $sql = <<<SQL
SELECT *
FROM M_変形労働ﾊﾟﾀｰﾝ WITH (NOLOCK)
WHERE 企業CD = :kigyoCode
AND 変形労働ﾊﾟﾀｰﾝCD = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectExistData();
    }

    /**
     * 月度リスト作成処理。
     *
     * @return array 年度 × 月度 × (年月,開始日,終了日,範囲,日数)の３次元配列
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     * @throws Exception
     */
    public function createGetsudoList(): array
    {
        $kigyoMaster = new MKigyoDao($this->info);
        $baseDao = new KintaiDao($this->info);
        $kintaiMaster = $this->selectKintaiMaster($this->getAspitSession()->workComCode());

        //前年、当年、翌年のリスト
        $nendoYearList = [
            date_create_immutable('previous year')->format('Y'),
            date_create_immutable('today')->format('Y'),
            date_create_immutable('next year')->format('Y'),
        ];
        //年度ループ
        foreach ($nendoYearList as $nendoIdx => $nendoYear) {
            //年度開始月度を取得
            $nendoStartGetsudo = $baseDao->getNendoGetsudoByNendoForKintai($nendoYear, $kintaiMaster['人件費累計開始日'], $kigyoMaster->selectByKigyoCode($this->getAspitSession()->workComCode())['年度ﾌﾗｸﾞ'])['from'];

            $tempDate = date_create_immutable(substr($nendoStartGetsudo, 0, 4) . '-' . str_pad($kintaiMaster['人件費累計開始日'], 2, '0', STR_PAD_LEFT) . '-01');
            //月度ループ
            for ($getsudoIdx = 0; $getsudoIdx < 12; $getsudoIdx++) {
                $getsudoList[$nendoIdx][$getsudoIdx]['年月'] = $nendoYear . '/' . $tempDate->format('m');
                $tempGetsudoDate = $this->getGetsudoDate($tempDate->format('Y/m'), $kintaiMaster['締日'], $kintaiMaster['月度ﾌﾗｸﾞ']);
                $getsudoList[$nendoIdx][$getsudoIdx]['開始日'] = $tempGetsudoDate['from'];
                $getsudoList[$nendoIdx][$getsudoIdx]['終了日'] = $tempGetsudoDate['to'];
                $getsudoList[$nendoIdx][$getsudoIdx]['範囲'] = $tempGetsudoDate['from'] . ' ～ ' . $tempGetsudoDate['to'];
                $getsudoList[$nendoIdx][$getsudoIdx]['日数'] = (string)(date_diff(date_create($tempGetsudoDate['to']), date_create($tempGetsudoDate['from']))->days + 1);
                //次月へ進む
                $tempDate = $tempDate->modify('+1 month');
            }
        }
        return $getsudoList;
    }

    /**
     * [M_勤怠基本]を取得
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    private function selectKintaiMaster(string $kigyoCode): array
    {
        $sql = <<<SQL
SELECT
  人件費累計開始日
, 締日
, 月度ﾌﾗｸﾞ
FROM M_勤怠基本 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_変形労働別月別所定時間設定]を取得
     *
     *
     * @throws AspitDatabaseException
     */
    public function selectFixedTime(string $patternCode, array $getsudoList): array
    {
        $sql = <<<SQL
SELECT
  [企業CD]
  , [変形労働ﾊﾟﾀｰﾝCD]
  , [年]
  , [年月]
  , [月所定時間]
  , [月所定時間PA]
FROM [M_変形労働別月別所定時間設定] WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 変形労働ﾊﾟﾀｰﾝCD = :patternCode
AND [年] BETWEEN :nendoFrom AND :nendoTo
ORDER BY [年月]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('nendoFrom', substr($getsudoList[0][0]['年月'], 0, 4));
        $stmt->bindStrValue('nendoTo', substr($getsudoList[2][0]['年月'], 0, 4));
        $tempArray = $stmt->selectArrayData();

        $returnList = [];
        foreach ($tempArray as $row) {
            $returnList[$row['年月']]['月所定時間社員'] = $row['月所定時間'];
            $returnList[$row['年月']]['月所定時間PA'] = $row['月所定時間PA'];
        }

        return $returnList;
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]データ更新処理
     *
     * @param array  $data       更新データ配列
     * @param string $updateDate 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateChangeWorkPatternData(array $data, string $updateDate)
    {
        if ($data['execMode'] === self::EXEC_MODE_INSERT) {
            //[M_変形労働ﾊﾟﾀｰﾝ]存在確認
            $existsChangeWorkPatternData = $this->selectExistsChangeWorkPatternData($data['patternCode']);
            if ($existsChangeWorkPatternData) {
                //データ登録済みエラー
                return -1;
            }
        } else {
            //[M_履歴_変形労働ﾊﾟﾀｰﾝ]データ登録
            $this->insertHistoryChangeWorkPatternData($updateDate, $data['patternCode']);
        }
        //[M_変形労働ﾊﾟﾀｰﾝ]データ削除
        $this->deleteChangeWorkPatternData($data['patternCode']);
        if ($data['execMode'] === self::EXEC_MODE_INSERT || $data['execMode'] === self::EXEC_MODE_UPDATE) {
            //[M_変形労働ﾊﾟﾀｰﾝ]データ登録
            $this->insertChangeWorkPatternData($data, $updateDate);
        } else {
            //[M_変形労働ﾊﾟﾀｰﾝ選択]データ削除
            $this->deleteChangeWorkPatternSelectData($data['patternCode']);
        }
        //[TMP_店舗別変形労働ﾊﾟﾀｰﾝ]削除
        $this->deleteTmpChangeWorkPattern();
        return 0;
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]存在チェック
     *
     * @param string $patternCode パターンCD
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistsChangeWorkPatternData(string $patternCode)
    {
        $sql = <<<SQL
SELECT *
FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 変形労働ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        return $stmt->selectExistData();
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]データ削除
     *
     * @param string $patternCode パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteChangeWorkPatternData(string $patternCode)
    {
        $sql = <<<SQL
DELETE FROM dbo.M_変形労働ﾊﾟﾀｰﾝ
WHERE dbo.M_変形労働ﾊﾟﾀｰﾝ.企業CD = :kigyoCode
AND dbo.M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->executeSql();
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ選択]データ削除
     *
     * @param string $patternCode パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteChangeWorkPatternSelectData(string $patternCode)
    {
        $sql = <<<SQL
DELETE FROM dbo.M_変形労働ﾊﾟﾀｰﾝ選択
WHERE dbo.M_変形労働ﾊﾟﾀｰﾝ選択.企業CD = :kigyoCode
AND dbo.M_変形労働ﾊﾟﾀｰﾝ選択.変形労働ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->executeSql();
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]データ登録
     *
     * @param array $data 登録データ配列
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertChangeWorkPatternData(array $data, string $updateDate)
    {
        $sql = <<<SQL
INSERT INTO M_変形労働ﾊﾟﾀｰﾝ (
企業CD
, 変形労働ﾊﾟﾀｰﾝCD
, 変形労働ﾊﾟﾀｰﾝ名称
, 日労働時間
, 日労働時間PA
, 週労働時間
, 週労働時間PA
, 月換算用労働時間
, 月換算用労働時間PA
, 日労働時間留学生
, 週労働時間留学生
, 桁数
, 端数処理
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :patternCode
, :patternName
, :dayWorkTime_Shain
, :dayWorkTime_PA
, :weekWorkTime_Shain
, :weekWorkTime_PA
, :monthWorkTime_Shain
, :monthWorkTime_PA
, :dayWorkTime_Foreign
, :weekWorkTime_Foreign
, :monthDigit
, :monthHasuShori
, :userId
, :updateDate
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $data['patternCode']);
        $stmt->bindStrValue('patternName', $data['patternName']);
        $stmt->bindIntValue('dayWorkTime_Shain', $data['dayWorkTime_Shain']);
        $stmt->bindIntValue('dayWorkTime_PA', $data['dayWorkTime_PA']);
        $stmt->bindIntValue('weekWorkTime_Shain', $data['weekWorkTime_Shain']);
        $stmt->bindIntValue('weekWorkTime_PA', $data['weekWorkTime_PA']);
        $stmt->bindIntValue('monthWorkTime_Shain', $data['monthWorkTime_Shain']);
        $stmt->bindIntValue('monthWorkTime_PA', $data['monthWorkTime_PA']);
        $stmt->bindIntValue('dayWorkTime_Foreign', $data['dayWorkTime_Foreign']);
        $stmt->bindIntValue('weekWorkTime_Foreign', $data['weekWorkTime_Foreign']);
        $stmt->bindIntValue('monthDigit', $data['changeWorkType'] === self::CHANGE_WORK_TYPE_MONTH || $data['execMode'] === self::EXEC_MODE_UPDATE ? $data['monthDigit'] : '0');
        $stmt->bindIntValue('monthHasuShori', $data['changeWorkType'] === self::CHANGE_WORK_TYPE_MONTH || $data['execMode'] === self::EXEC_MODE_UPDATE ? $data['monthHasuShori'] : '2');
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', $updateDate);
        return $stmt->executeSql();
    }

    /**
     * [TMP_店舗別変形労働ﾊﾟﾀｰﾝ]削除
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTmpChangeWorkPattern()
    {
        $sql = <<<SQL
DELETE FROM dbo.TMP_店舗別変形労働ﾊﾟﾀｰﾝ
WHERE dbo.TMP_店舗別変形労働ﾊﾟﾀｰﾝ.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->executeSql();
    }

    /**
     * [M_履歴_変形労働ﾊﾟﾀｰﾝ]データ登録
     *
     * @param string $updateDate  変更日付
     * @param string $patternCode パターンCD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertHistoryChangeWorkPatternData(string $updateDate, string $patternCode)
    {
        $sql = <<<SQL
INSERT INTO [M_履歴_変形労働ﾊﾟﾀｰﾝ] (
 [変更日付]
 ,[企業CD]
 ,[変形労働ﾊﾟﾀｰﾝCD]
 ,[変形労働ﾊﾟﾀｰﾝ名称]
 ,[日労働時間]
 ,[日労働時間PA]
 ,[週労働時間]
 ,[週労働時間PA]
 ,[月換算用労働時間]
 ,[月換算用労働時間PA]
 ,[日労働時間留学生]
 ,[週労働時間留学生]
 ,[桁数]
 ,[端数処理]
 ,[ﾕｰｻﾞID]
 ,[更新日付]
 )
 SELECT
   :updateDate AS 変更日付
   ,[企業CD]
   ,[変形労働ﾊﾟﾀｰﾝCD]
   ,[変形労働ﾊﾟﾀｰﾝ名称]
   ,[日労働時間]
   ,[日労働時間PA]
   ,[週労働時間]
   ,[週労働時間PA]
   ,[月換算用労働時間]
   ,[月換算用労働時間PA]
   ,[日労働時間留学生]
   ,[週労働時間留学生]
   ,[桁数]
   ,[端数処理]
   ,[ﾕｰｻﾞID]
   ,[更新日付]
 FROM [M_変形労働ﾊﾟﾀｰﾝ]
 WHERE [企業CD] = :kigyoCode
 AND [変形労働ﾊﾟﾀｰﾝCD] = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDate', $updateDate);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $patternCode);
        return $stmt->executeSql();
    }

    /**
     * [M_変形労働別月別所定時間設定]データ更新処理
     *
     * @param array  $data       更新データ配列
     * @param string $updateDate 更新日付
     * @throws AspitDatabaseException
     */
    public function updateChangWorkMonthFixedTime(array $data, string $updateDate)
    {
        if ($data['execMode'] !== self::EXEC_MODE_INSERT) {
            //[M_履歴_変形労働別月別所定時間設定]データ登録
            $this->insertHistoryChangWorkMonthFixedTime($updateDate, $data);
        }
        if ($data['execMode'] === self::EXEC_MODE_INSERT || $data['execMode'] === self::EXEC_MODE_UPDATE) {
            //[M_変形労働別月別所定時間設定]データ削除
            $this->deleteChangWorkMonthFixedTimeByNendo($data);
            //所定時間の入力がある月度のみ抽出し二次元配列に変換
            $dataListByMonth = [];
            for ($idx1 = 1; $idx1 <= 3; $idx1++) {
                for ($idx2 = 1; $idx2 <= 12; $idx2++) {
                    $tempGetsudo = $data['nendo_' . $idx1] . str_pad((string)$idx2, 2, '0', STR_PAD_LEFT);
                    if ($data['monthFixedTimeShain_' . $tempGetsudo] !== '' && $data['monthFixedTimePA_' . $tempGetsudo] !== '') {
                        $dataListByMonth[$tempGetsudo]['monthFixedTimeShain'] = $data['monthFixedTimeShain_' . $tempGetsudo];
                        $dataListByMonth[$tempGetsudo]['monthFixedTimePA'] = $data['monthFixedTimePA_' . $tempGetsudo];
                    }
                }
            }
            if (count($dataListByMonth)) {
                //[M_変形労働別月別所定時間設定]データ登録
                $this->insertChangWorkMonthFixedTime($data['patternCode'], $dataListByMonth, $updateDate);
            }
        } else {
            //[M_変形労働別月別所定時間設定]データ削除
            $this->deleteChangWorkMonthFixedTime($data);
        }
    }

    /**
     * [M_変形労働別月別所定時間設定]データ削除
     *
     * @param array $dataList 更新値
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteChangWorkMonthFixedTimeByNendo(array $dataList)
    {
        $sql = <<<SQL
DELETE FROM dbo.M_変形労働別月別所定時間設定
WHERE dbo.M_変形労働別月別所定時間設定.企業CD = :kigyoCode
AND dbo.M_変形労働別月別所定時間設定.変形労働ﾊﾟﾀｰﾝCD = :patternCode
AND dbo.M_変形労働別月別所定時間設定.年 IN(:nendo_1 ,:nendo_2,:nendo_3)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $dataList['patternCode']);
        $stmt->bindStrValue('nendo_1', $dataList['nendo_1']);
        $stmt->bindStrValue('nendo_2', $dataList['nendo_2']);
        $stmt->bindStrValue('nendo_3', $dataList['nendo_3']);

        $stmt->executeSql();
    }

    /**
     * [M_変形労働別月別所定時間設定]データ登録
     *
     * @param string $patternCode 変形労働パターンCD
     * @param array  $dataList    登録データ（月度×所定時間の２次元配列）
     * @param string $updateDate  更新日付
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertChangWorkMonthFixedTime(string $patternCode, array $dataList, string $updateDate)
    {
        $sql = 'INSERT INTO';
        $sql .= ' M_変形労働別月別所定時間設定 (';
        $sql .= '  企業CD';
        $sql .= ', 変形労働ﾊﾟﾀｰﾝCD';
        $sql .= ', 年';
        $sql .= ', 年月';
        $sql .= ', 月所定時間';
        $sql .= ', 月所定時間PA';
        $sql .= ', ﾕｰｻﾞID';
        $sql .= ', 更新日付';
        $sql .= ')';
        $selectList = [];
        foreach ($dataList as $getsudo => $data) {
            $selectList[] = <<<SELECT_SQL
 SELECT
  :kigyoCode_{$getsudo}
, :patternCode_{$getsudo}
, :nendo_{$getsudo}
, :nenGetsudo_{$getsudo}
, :monthFixedTimeShain_{$getsudo}
, :monthFixedTimePA_{$getsudo}
, :userId_{$getsudo}
, :updateDate_{$getsudo}
SELECT_SQL;
        }
        $sql .= implode(' UNION ALL ', $selectList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($dataList as $getsudo => $data) {
            $getsudo = (string)$getsudo;
            $stmt->bindIntValue('kigyoCode_' . $getsudo, $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('patternCode_' . $getsudo, $patternCode);
            $stmt->bindStrValue('nendo_' . $getsudo, substr($getsudo, 0, 4));
            $stmt->bindStrValue('nenGetsudo_' . $getsudo, substr($getsudo, 0, 4) . '/' . substr($getsudo, -2));
            $stmt->bindDecValue('monthFixedTimeShain_' . $getsudo, $data['monthFixedTimeShain']);
            $stmt->bindDecValue('monthFixedTimePA_' . $getsudo, $data['monthFixedTimePA']);
            $stmt->bindStrValue('userId_' . $getsudo, $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDate_' . $getsudo, $updateDate);
        }
        $stmt->executeSql();
    }

    /**
     * [M_変形労働別月別所定時間設定]データ削除
     *
     * @param array $dataList 更新値
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteChangWorkMonthFixedTime(array $dataList)
    {
        $sql = <<<SQL
DELETE FROM dbo.M_変形労働別月別所定時間設定
WHERE dbo.M_変形労働別月別所定時間設定.企業CD = :kigyoCode
AND dbo.M_変形労働別月別所定時間設定.変形労働ﾊﾟﾀｰﾝCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $dataList['patternCode']);
        $stmt->executeSql();
    }

    /**
     * [M_履歴_変形労働別月別所定時間設定]データ登録
     *
     * @param string $updateDate 変更日付
     * @param array  $data       更新データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertHistoryChangWorkMonthFixedTime(string $updateDate, array $data)
    {
        $sql = <<<SQL
INSERT INTO [M_履歴_変形労働別月別所定時間設定] (
 [変更日付]
 ,[企業CD]
 ,[変形労働ﾊﾟﾀｰﾝCD]
 ,[年]
 ,[年月]
 ,[月所定時間]
 ,[月所定時間PA]
 ,[ﾕｰｻﾞID]
 ,[更新日付]
 )
 SELECT
   :updateDate AS 変更日付
   ,[企業CD]
   ,[変形労働ﾊﾟﾀｰﾝCD]
   ,[年]
   ,[年月]
   ,[月所定時間]
   ,[月所定時間PA]
   ,[ﾕｰｻﾞID]
   ,[更新日付]
 FROM [M_変形労働別月別所定時間設定]
 WHERE [企業CD] = :kigyoCode
 AND [変形労働ﾊﾟﾀｰﾝCD] = :patternCode
SQL;
        if ($data['execMode'] === self::EXEC_MODE_UPDATE) {
            $sql .= ' AND [年] IN(:nendo_1, :nendo_2, :nendo_3)';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDate', $updateDate);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternCode', $data['patternCode']);
        if ($data['execMode'] === self::EXEC_MODE_UPDATE) {
            $stmt->bindStrValue('nendo_1', $data['nendo_1']);
            $stmt->bindStrValue('nendo_2', $data['nendo_2']);
            $stmt->bindStrValue('nendo_3', $data['nendo_3']);
        }
        $stmt->executeSql();
    }

}
