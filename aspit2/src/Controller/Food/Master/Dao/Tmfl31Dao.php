<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「警告詳細設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version  Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
class Tmfl31Dao extends BaseAspitFoodDao
{
    const EXEC_MODE_INSERT = "1";
    const EXEC_MODE_UPDATE = "2";
    const EXEC_MODE_DELETE = "9";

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
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]のリストを取得
     *
     * @param array      $requestData 検索条件
     * @param PagingItem $pagingItem  ページングデータ
     * @return PagingItem
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectPatternPagingData(array $requestData, PagingItem $pagingItem)
    {
        $sql = <<<sql
SELECT
  企業CD
, 変形詳細ﾊﾟﾀｰﾝCD
, 変形詳細ﾊﾟﾀｰﾝ名称
FROM M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode_1
AND 変形詳細ﾊﾟﾀｰﾝCD = 0
UNION ALL
SELECT
	 企業CD
	,変形詳細ﾊﾟﾀｰﾝCD
	,変形詳細ﾊﾟﾀｰﾝ名称
FROM M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode_2
AND 変形詳細ﾊﾟﾀｰﾝCD <> 0
sql;
        switch ($requestData['patternCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $sql .= ' AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCodeFrom ';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $sql .= ' AND 変形詳細ﾊﾟﾀｰﾝCD >= :patternCodeFrom ';
                }
                if ($this->notEmpty($requestData['patternCodeTo'])) {
                    $sql .= ' AND 変形詳細ﾊﾟﾀｰﾝCD <= :patternCodeTo ';
                }
                break;
        }
        // パターン名
        if ($requestData["patternNameSearch"] !== "") {
            if ($requestData["patternNameMethod"] === NameMethod::FUZZY_SEARCH ||
                $requestData["patternNameMethod"] === NameMethod::FORWARD_MATCH ||
                $requestData["patternNameMethod"] === NameMethod::BACKWARD_MATCH
            ) {
                $sql .= " AND 変形詳細ﾊﾟﾀｰﾝ名称 LIKE :patternName ";
            } else if ($requestData["patternNameMethod"] === NameMethod::EXACT_MATCH) {
                $sql .= " AND 変形詳細ﾊﾟﾀｰﾝ名称 = :patternName ";
            }
        }
        $sql .= "ORDER BY 変形詳細ﾊﾟﾀｰﾝCD";

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode_1", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("kigyoCode_2", $this->getAspitSession()->workComCode());
        switch ($requestData['patternCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $stmt->bindIntValue("patternCodeFrom", $requestData['patternCodeFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['patternCodeFrom'])) {
                    $stmt->bindIntValue("patternCodeFrom", $requestData['patternCodeFrom']);
                }
                if ($this->notEmpty($requestData['patternCodeTo'])) {
                    $stmt->bindIntValue("patternCodeTo", $requestData['patternCodeTo']);
                }
                break;
        }
        if ($requestData["patternNameSearch"] !== "") {
            if ($requestData["patternNameMethod"] === NameMethod::FUZZY_SEARCH) {
                $stmt->bindStrValue("patternName", "%" . $requestData['patternNameSearch'] . "%");
            } else if ($requestData["patternNameMethod"] === NameMethod::EXACT_MATCH) {
                $stmt->bindStrValue("patternName", $requestData['patternNameSearch']);
            } else if ($requestData["patternNameMethod"] === NameMethod::FORWARD_MATCH) {
                $stmt->bindStrValue("patternName", $requestData['patternNameSearch'] . "%");
            } else if ($requestData["patternNameMethod"] === NameMethod::BACKWARD_MATCH) {
                $stmt->bindStrValue("patternName", "%" . $requestData['patternNameSearch']);
            }
        }

        return $stmt->selectPageData($pagingItem);
    }

    /**
     * 警告詳細設定データを取得する
     * [M_企業変形]と[M_企業変形詳細ﾊﾟﾀｰﾝ]のデータを返却する
     *
     * @param array $requestData
     * @return array
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectChangeWorkSetting(array $requestData)
    {

        // 基本設定取得
        $kigyoChangeWorkMaster = $this->selectMKigyoChangeWork($requestData["kigyoCode"]);

        // 警告詳細選択遷移ﾌﾗｸﾞ
        $readOnlyFlg = false;
        if (array_key_exists("moveFromPatternSelectFlg", $requestData) && $requestData["moveFromPatternSelectFlg"] === "1") {
            $readOnlyFlg = true;
        }

        if ($requestData["execMode"] !== self::EXEC_MODE_INSERT || $readOnlyFlg) {
            // [M_企業変形詳細ﾊﾟﾀｰﾝ]を取得（選択データ）
            $settingData = $this->selectChangeWorkSettingFromMaster($requestData["kigyoCode"], $requestData["selectedPatternCode"]);
        } else {
            // [MNT_変形労働種別労基限度設定]を取得（変形労働の種別から）
            $settingData = $this->selectChangeWorkSettingFromLimit($kigyoChangeWorkMaster["変形労働"]);

            // 企業基本設定存在確認
            if (!$this->selectExistsKigyoBasePattern()) {
                $settingData = $settingData + ["existsKigyoBasePattern" => "0"];
            } else {
                $settingData = $settingData + ["existsKigyoBasePattern" => "1"];
            }
        }

        return $kigyoChangeWorkMaster + $settingData;
    }

    /**
     * [M_企業変形]を取得
     * ※データがない場合は初期値を設定して返却
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function selectMKigyoChangeWork(string $kigyoCode)
    {
        $sql = <<<sql
SELECT
     変形労働
    ,年初日
    ,労基限度設定区分
FROM M_企業変形 WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue("kigyoCode", $kigyoCode);

            $ret = $stmt->selectFirstRow();

        } catch (AspitNoRecordException $e) {
            $ret = [
                "変形労働"       => "0"
                , "年初日"      => ""
                , "労基限度設定区分" => "0"
            ];
        }

        return $ret;
    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]を取得
     *
     * @param string $kigyoCode   企業CD
     * @param string $patternCode パターンCD
     * @return array
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function selectChangeWorkSettingFromMaster(string $kigyoCode, string $patternCode)
    {
        $sql = <<<sql
SELECT
	 シフト_社員労働時間_日
	,シフト_社員労働時間_週
	,シフト_社員労働時間_週_月年換算
	,シフト_PA労働時間_日
	,シフト_PA労働時間_週
	,シフト_PA労働時間_週_月年換算
	,シフト_年間労働日数_警告
	,シフト_連続勤務日数_警告
	,勤怠_社員労働時間_日
	,勤怠_社員労働時間_週
	,勤怠_社員労働時間_週_月年換算
	,勤怠_PA労働時間_日
	,勤怠_PA労働時間_週
	,勤怠_PA労働時間_週_月年換算
	,勤怠_年間労働日数_警告
	,勤怠_連続勤務日数_警告
	,労基限度_社員労働時間_日
	,労基限度_社員労働時間_週
	,労基限度_社員労働時間_週_月年換算
	,労基限度_PA労働時間_日
	,労基限度_PA労働時間_週
	,労基限度_PA労働時間_週_月年換算
	,労基限度_年間労働日数_警告
	,労基限度_連続勤務日数_警告
	,シフト_留学生労働時間_日
	,シフト_留学生労働時間_週
	,勤怠_留学生労働時間_日
	,勤怠_留学生労働時間_週
	,労基限度_留学生労働時間_日
	,労基限度_留学生労働時間_週
	,勤怠_残業時間_1週間
	,勤怠_残業時間_2週間
	,勤怠_残業時間_4週間
	,勤怠_残業時間_1ヶ月
	,勤怠_残業時間_2ヶ月
	,勤怠_残業時間_3ヶ月
	,勤怠_残業時間_1年間
	,シフト_残業時間_1週間
	,シフト_残業時間_2週間
	,シフト_残業時間_4週間
	,シフト_残業時間_1ヶ月
	,シフト_残業時間_2ヶ月
	,シフト_残業時間_3ヶ月
	,シフト_残業時間_1年間
	,勤怠_１か月残業時間_設定1日数
	,勤怠_１か月残業時間_設定2日数
	,勤怠_１か月残業時間_設定3日数
	,勤怠_１か月残業時間_設定4日数
	,勤怠_１か月残業時間_設定1
	,勤怠_１か月残業時間_設定2
	,勤怠_１か月残業時間_設定3
	,勤怠_１か月残業時間_設定4
	,変形詳細ﾊﾟﾀｰﾝ名称
FROM M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $kigyoCode);
        $stmt->bindIntValue("patternCode", $patternCode);

        return $stmt->selectFirstRow();
    }

    /**
     * [MNT_変形労働種別労基限度設定]から変形詳細ﾊﾟﾀｰﾝ情報を取得
     *
     * @param string $changeWorkType 変形労働の種別
     * @return array
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function selectChangeWorkSettingFromLimit(string $changeWorkType)
    {
        $sql = <<<sql
SELECT
     シフト_社員労働時間_日
    ,シフト_社員労働時間_週
    ,シフト_社員労働時間_週_月年換算
    ,シフト_PA労働時間_日
    ,シフト_PA労働時間_週
    ,シフト_PA労働時間_週_月年換算
    ,シフト_年間労働日数_警告
    ,シフト_連続勤務日数_警告
    ,勤怠_社員労働時間_日
    ,勤怠_社員労働時間_週
    ,勤怠_社員労働時間_週_月年換算
    ,勤怠_PA労働時間_日
    ,勤怠_PA労働時間_週
    ,勤怠_PA労働時間_週_月年換算
    ,勤怠_年間労働日数_警告
    ,勤怠_連続勤務日数_警告
    ,労基限度_社員労働時間_日
    ,労基限度_社員労働時間_週
    ,労基限度_社員労働時間_週_月年換算
    ,労基限度_PA労働時間_日
    ,労基限度_PA労働時間_週
    ,労基限度_PA労働時間_週_月年換算
    ,労基限度_年間労働日数_警告
    ,労基限度_連続勤務日数_警告
    ,シフト_留学生労働時間_日
    ,シフト_留学生労働時間_週
    ,勤怠_留学生労働時間_日
    ,勤怠_留学生労働時間_週
    ,労基限度_留学生労働時間_日
    ,労基限度_留学生労働時間_週
    ,勤怠_残業時間_1週間
    ,勤怠_残業時間_2週間
    ,勤怠_残業時間_4週間
    ,勤怠_残業時間_1ヶ月
    ,勤怠_残業時間_2ヶ月
    ,勤怠_残業時間_3ヶ月
    ,勤怠_残業時間_1年間
    ,シフト_残業時間_1週間
    ,シフト_残業時間_2週間
    ,シフト_残業時間_4週間
    ,シフト_残業時間_1ヶ月
    ,シフト_残業時間_2ヶ月
    ,シフト_残業時間_3ヶ月
    ,シフト_残業時間_1年間
    ,0 AS 勤怠_１か月残業時間_設定1日数
    ,0 AS 勤怠_１か月残業時間_設定2日数
    ,0 AS 勤怠_１か月残業時間_設定3日数
    ,0 AS 勤怠_１か月残業時間_設定4日数
    ,0 AS 勤怠_１か月残業時間_設定1
    ,0 AS 勤怠_１か月残業時間_設定2
    ,0 AS 勤怠_１か月残業時間_設定3
    ,0 AS 勤怠_１か月残業時間_設定4    
FROM MNT_変形労働種別労基限度設定 
WHERE
    変形労働 = :changeWorkType
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("changeWorkType", $changeWorkType);

        return $stmt->selectFirstRow();
    }

    /**
     * M_企業変形詳細ﾊﾟﾀｰﾝに企業の基本設定があるか判定
     *
     * @return bool
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function selectExistsKigyoBasePattern()
    {
        $sql = <<<sql
SELECT
    企業CD
FROM M_企業変形詳細ﾊﾟﾀｰﾝ 
WHERE
    企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = 0
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 複写元年度リストを取得
     *
     * @param string $patternCode パターンCD
     * @param string $targetYear  対象年度
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectYearList(string $patternCode, string $targetYear)
    {
        $sql = <<<sql
SELECT
    年度 
FROM M_企業年変形月労働時間 WITH(NOLOCK) 
WHERE
    企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
AND (年度 = 0 OR 年度 >= :targetYear)
GROUP BY 年度
ORDER BY CASE WHEN 年度 = 0 THEN 9999 ELSE 年度 END DESC 
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", $patternCode);
        $stmt->bindIntValue("targetYear", (int)$targetYear - 10);

        return $stmt->selectArrayData();
    }

    /**
     * 労働時間設定の一時保存データを取得
     *
     * @param array $requestData
     * @param int   $isInternational 留学生ﾌﾗｸﾞ
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectTempSaveDataList(array $requestData, int $isInternational)
    {
        $sql = <<<sql
SELECT
	 シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間 
	,削除ﾌﾗｸﾞ 
	,月
FROM WM_企業年変形月労働時間2018 WITH(NOLOCK)
WHERE
	AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
AND 年度 = :year
AND 留学生ﾌﾗｸﾞ = :internationalFlg
AND 削除ﾌﾗｸﾞ = 0
ORDER BY
	留学生ﾌﾗｸﾞ
,CASE WHEN 月 < :startMonth THEN 月+12 ELSE 月 END
sql;
        if ($requestData["workTimeRegisterType"] === "0") {
            //通常登録の場合
            if ($requestData["workTimeSettingType"] === "0") {
                // 基本設定
                $copyYear = 0;
            } else {
                // 年度設定
                $copyYear = $requestData["selectSettingYear"];
            }
        } else {
            // 複写登録の場合
            $copyYear = $requestData["copyBaseYear"];
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue("aspitId", $this->getAspitID());
        $stmt->bindStrValue("createDateTime", $requestData["createDateTime"]);
        $stmt->bindIntValue("kigyoCode", $requestData["kigyoCode"]);
        $stmt->bindIntValue("patternCode", $requestData["patternCode"]);
        $stmt->bindIntValue("year", $copyYear);
        $stmt->bindIntValue("internationalFlg", $isInternational);
        $stmt->bindIntValue("startMonth", substr($requestData["yearStartDate"], 0, 2));

        $list = $stmt->selectArrayData();
        if (count($list) <= 0) {
            return [];
        } else {
            $result = [];
            foreach ($list as $key => $value) {
                $result[$value["月"]] = $value;
            }

            return $result;
        }
    }

    /**
     * 労働時間設定データを取得 (TMFL32[警告パターン選択]からの表示時)
     *
     * @param array $requestData
     * @param int   $isInternational 留学生ﾌﾗｸﾞ
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectWorkTimeSettingDataList(array $requestData, int $isInternational)
    {
        $sql = <<<sql
SELECT
	 シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間 
	,月
FROM M_企業年変形月労働時間 WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
AND 年度 = :year
AND 留学生ﾌﾗｸﾞ = :internationalFlg
ORDER BY
	留学生ﾌﾗｸﾞ
,CASE WHEN 月 < :startMonth THEN 月+12 ELSE 月 END
sql;
        // 設定条件(基本設定 or 年度設定)
        if ($requestData["workTimeSettingType"] === "0") {
            $year = 0;
        } else {
            $year = $requestData["selectSettingYear"];
        }

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $requestData["kigyoCode"]);
        $stmt->bindIntValue("patternCode", $requestData["patternCode"]);
        $stmt->bindIntValue("year", $year);
        $stmt->bindIntValue("internationalFlg", $isInternational);
        $stmt->bindIntValue("startMonth", substr($requestData["yearStartDate"], 0, 2));

        $list = $stmt->selectArrayData();
        if (count($list) <= 0) {
            return [];
        } else {
            $result = [];
            foreach ($list as $key => $value) {
                $result[$value["月"]] = $value;
            }

            return $result;
        }
    }

    /**
     * 一時保存データがない場合のワークデータ作成
     *
     * @param array  $requestData      送信データ配列
     * @param string $internationalFlg 留学生ﾌﾗｸﾞ
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function insertDefaultTempSaveData(array $requestData, string $internationalFlg)
    {
        $sql = <<<sql
INSERT INTO WM_企業年変形月労働時間2018
(
	 AspitID
	,作成日時
	,企業CD
	,変形詳細ﾊﾟﾀｰﾝCD
	,年度
	,月
	,留学生ﾌﾗｸﾞ
	,シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間
	,削除ﾌﾗｸﾞ
)
SELECT
	 :aspitId
	,:createDateTime
	,企業CD
	,変形詳細ﾊﾟﾀｰﾝCD
	,年度
	,月
	,留学生ﾌﾗｸﾞ
	,シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間
	,0
FROM M_企業年変形月労働時間 WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
AND 年度 = :year
AND 留学生ﾌﾗｸﾞ = :internationalFlg
sql;
        if ($requestData["workTimeRegisterType"] === "0") {
            //通常登録の場合
            if ($requestData["workTimeSettingType"] === "0") {
                // 基本設定
                $copyYear = 0;
            } else {
                // 年度設定
                $copyYear = $requestData["selectSettingYear"];
            }
        } else {
            // 複写登録の場合
            $copyYear = $requestData["copyBaseYear"];
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue("aspitId", $this->getAspitID());
        $stmt->bindStrValue("createDateTime", $requestData["createDateTime"]);
        $stmt->bindIntValue("kigyoCode", $requestData["kigyoCode"]);
        $stmt->bindIntValue("year", $copyYear);
        $stmt->bindIntValue("patternCode", $requestData["patternCode"]);
        $stmt->bindIntValue("internationalFlg", $internationalFlg);

        $stmt->executeSql();
    }

    /**
     * 一時保存データ削除（更新時削除）
     *
     * @param bool   $beforeUpdate     true:更新時削除、false:レイヤ破棄時削除
     * @param array  $data             送信データ配列
     * @param string $internationalFlg 留学生ﾌﾗｸﾞ
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function deleteTempSaveData(bool $beforeUpdate, array $data, string $internationalFlg)
    {
        $sql = <<<sql
DELETE FROM [dbo].[WM_企業年変形月労働時間2018]
WHERE
    [AspitID] = :aspitId
AND [作成日時] = :createDateTime
AND [企業CD] = :kigyoCode
AND [変形詳細ﾊﾟﾀｰﾝCD] = :patternCode
sql;
        if ($beforeUpdate) {
            $sql .= " AND [年度] = :year ";
            $sql .= " AND [留学生ﾌﾗｸﾞ] = :internationalFlg ";
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue("aspitId", $this->getAspitID());
        $stmt->bindStrValue("createDateTime", $data["createDateTime"]);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", $data["patternCode"]);
        if ($beforeUpdate) {
            $stmt->bindIntValue("year", $data["selectSettingYear"]);
            $stmt->bindIntValue("internationalFlg", $internationalFlg);
        }

        $stmt->executeSql();
    }

    /**
     * 一時保存データ削除（一時削除）
     *
     * @param array  $data             送信データ配列
     * @param string $internationalFlg 留学生ﾌﾗｸﾞ
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function updateTempSaveDataDeleteFlg(array $data, string $internationalFlg)
    {
        $sql = <<<sql
UPDATE WM_企業年変形月労働時間2018
SET
    削除ﾌﾗｸﾞ = 1
WHERE
    AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
AND 年度 = :year
AND 留学生ﾌﾗｸﾞ = :internationalFlg
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue("aspitId", $this->getAspitID());
        $stmt->bindStrValue("createDateTime", $data["createDateTime"]);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", $data["patternCode"]);
        $stmt->bindIntValue("year", $data["selectSettingYear"]);
        $stmt->bindIntValue("internationalFlg", $internationalFlg);

        $stmt->executeSql();
    }

    /**
     * 一時保存データ登録
     *
     * @param array  $data             送信データ配列
     * @param string $internationalFlg 留学生ﾌﾗｸﾞ
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function insertTempSaveData(array $data, string $internationalFlg)
    {
        $sql = <<<sql
INSERT INTO WM_企業年変形月労働時間2018
(
	 AspitID
	,作成日時
	,企業CD
	,変形詳細ﾊﾟﾀｰﾝCD
	,年度
	,月
	,留学生ﾌﾗｸﾞ
	,シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間
	,削除ﾌﾗｸﾞ
) VALUES (
	 :aspitId
	,:createDateTime
	,:kigyoCode
	,:patternCode
	,:year
	,:month
	,:internationalFlg
	,:shift_shain
	,:shift_PA
	,:work_shain
	,:work_PA
	,:limit_shain
	,:limit_PA
	,0
)
sql;

        for ($i = 0; $i < 12; $i++) {
            $month = $i + (int)substr($data["yearStartDate"], 0, 2);
            if ($month > 12) $month -= 12;

            $stmt = $this->prepare($sql);
            $stmt->bindStrValue("aspitId", $this->getAspitID());
            $stmt->bindStrValue("createDateTime", $data["createDateTime"]);
            $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
            $stmt->bindIntValue("patternCode", $data["patternCode"]);
            $stmt->bindIntValue("year", $data["selectSettingYear"]);
            $stmt->bindIntValue("month", $month);
            $stmt->bindIntValue("internationalFlg", $internationalFlg);
            if ($internationalFlg === "0") {
                // 一般
                $stmt->bindIntValue("shift_shain", $data["inputNormalValue_{$i}_0"]);
                $stmt->bindIntValue("shift_PA", $data["inputNormalValue_{$i}_1"]);
                $stmt->bindIntValue("work_shain", $data["inputNormalValue_{$i}_2"]);
                $stmt->bindIntValue("work_PA", $data["inputNormalValue_{$i}_3"]);
                $stmt->bindIntValue("limit_shain", $data["inputNormalValue_{$i}_4"]);
                $stmt->bindIntValue("limit_PA", $data["inputNormalValue_{$i}_5"]);
            } else {
                // 留学生
                $stmt->bindIntValue("shift_shain", $data["inputInternationalValue_{$i}_0"]);
                $stmt->bindIntValue("shift_PA", 0);
                $stmt->bindIntValue("work_shain", $data["inputInternationalValue_{$i}_2"]);
                $stmt->bindIntValue("work_PA", 0);
                $stmt->bindIntValue("limit_shain", $data["inputInternationalValue_{$i}_4"]);
                $stmt->bindIntValue("limit_PA", 0);
            }
            $stmt->executeSql();
        }

    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]データ更新処理
     *
     * @param array  $data           更新データ配列
     * @param string $userId         ユーザーID
     * @param string $createDateTime 更新日時
     * @return int
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function registerChangeWorkPatternData(array $data, string $userId, string $createDateTime)
    {
        if ($data["execMode"] === self::EXEC_MODE_INSERT) {
            // [M_企業変形詳細ﾊﾟﾀｰﾝ]存在確認
            if ($this->selectExistsChangeWorkPatternData($data["patternCode"])) {
                // データ登録済みエラー
                return -1;
            }
        }

        // [M_企業変形詳細ﾊﾟﾀｰﾝ]データ削除
        $this->deleteChangeWorkPatternData($data["patternCode"]);

        // [M_企業変形詳細ﾊﾟﾀｰﾝ]データ登録
        if ($data["execMode"] === self::EXEC_MODE_INSERT || $data["execMode"] === self::EXEC_MODE_UPDATE) {
            $this->insertChangeWorkPatternData($data, $userId, $createDateTime);
        }

        // [M_企業年変形月労働時間]の削除
        $this->deleteWorkTimeSetting($data, $createDateTime);

        // [M_企業年変形月労働時間]の登録
        if ($data["execMode"] === self::EXEC_MODE_INSERT || $data["execMode"] === self::EXEC_MODE_UPDATE) {
            $this->insertWorkTimeSetting($data, $userId, $createDateTime);
        }

        return 0;
    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]存在チェック
     *
     * @param string $patternCode パターンコード
     * @return bool
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function selectExistsChangeWorkPatternData(string $patternCode)
    {
        $sql = <<<sql
SELECT
    企業CD
FROM 
    M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", $patternCode);

        return $stmt->selectExistData();
    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]データ削除
     *
     * @param string $patternCode パターンコード
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function deleteChangeWorkPatternData(string $patternCode)
    {
        $sql = <<<sql
DELETE FROM [dbo].[M_企業変形詳細ﾊﾟﾀｰﾝ]
WHERE
    企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", $patternCode);

        $stmt->executeSql();
    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]データ登録
     *
     * @param array  $data           登録データ配列
     * @param string $userId         ユーザーID
     * @param string $createDateTime 更新日時
     * @return int
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function insertChangeWorkPatternData(array $data, string $userId, string $createDateTime)
    {
        $sql = <<<sql
INSERT INTO M_企業変形詳細ﾊﾟﾀｰﾝ (
	 企業CD
	,変形詳細ﾊﾟﾀｰﾝCD
	,変形詳細ﾊﾟﾀｰﾝ名称
	,シフト_社員労働時間_日
	,シフト_社員労働時間_週
	,シフト_社員労働時間_週_月年換算
	,シフト_PA労働時間_日
	,シフト_PA労働時間_週
	,シフト_PA労働時間_週_月年換算
	,シフト_年間労働日数_警告
	,シフト_連続勤務日数_警告
	,勤怠_社員労働時間_日
	,勤怠_社員労働時間_週
	,勤怠_社員労働時間_週_月年換算
	,勤怠_PA労働時間_日
	,勤怠_PA労働時間_週
	,勤怠_PA労働時間_週_月年換算
	,勤怠_年間労働日数_警告
	,勤怠_連続勤務日数_警告
	,労基限度_社員労働時間_日
	,労基限度_社員労働時間_週
	,労基限度_社員労働時間_週_月年換算
	,労基限度_PA労働時間_日
	,労基限度_PA労働時間_週
	,労基限度_PA労働時間_週_月年換算
	,労基限度_年間労働日数_警告
	,労基限度_連続勤務日数_警告
	,シフト_留学生労働時間_日
	,シフト_留学生労働時間_週
	,勤怠_留学生労働時間_日
	,勤怠_留学生労働時間_週
	,労基限度_留学生労働時間_日
	,労基限度_留学生労働時間_週
	,勤怠_残業時間_1週間
	,勤怠_残業時間_2週間
	,勤怠_残業時間_4週間
	,勤怠_残業時間_1ヶ月
	,勤怠_残業時間_2ヶ月
	,勤怠_残業時間_3ヶ月
	,勤怠_残業時間_1年間
	,シフト_残業時間_1週間
	,シフト_残業時間_2週間
	,シフト_残業時間_4週間
	,シフト_残業時間_1ヶ月
	,シフト_残業時間_2ヶ月
	,シフト_残業時間_3ヶ月
	,シフト_残業時間_1年間
	,勤怠_１か月残業時間_設定1日数
	,勤怠_１か月残業時間_設定2日数
	,勤怠_１か月残業時間_設定3日数
	,勤怠_１か月残業時間_設定4日数
	,勤怠_１か月残業時間_設定1
	,勤怠_１か月残業時間_設定2
	,勤怠_１か月残業時間_設定3
	,勤怠_１か月残業時間_設定4 
	,ﾕｰｻﾞID
	,更新日付
) VALUES (
	 :kigyoCode
	,:patternCode
	,:patternName
	-- ｼﾌﾄ
	,:inputValue_0_0
	,:inputValue_1_0
	,:inputValue_2_0
	,:inputValue_0_1
	,:inputValue_1_1
	,:inputValue_2_1
	,:inputValue_3_0
	,:inputValue_4_0
	-- 勤怠
	,:inputValue_0_2
	,:inputValue_1_2
	,:inputValue_2_2
	,:inputValue_0_3
	,:inputValue_1_3
	,:inputValue_2_3
	,:inputValue_3_1
	,:inputValue_4_1
	-- 労基限度
	,:inputValue_0_4
	,:inputValue_1_4
	,:inputValue_2_4
	,:inputValue_0_5
	,:inputValue_1_5
	,:inputValue_2_5
	,:inputValue_3_2
	,:inputValue_4_2
	-- 留学生
	,:inputValue_5_0
	,:inputValue_6_0
	,:inputValue_5_1
	,:inputValue_6_1
	,:inputValue_5_2
	,:inputValue_6_2
	-- 勤怠_残業時間
	,:inputValueOverTime_0_1
	,:inputValueOverTime_1_1
	,:inputValueOverTime_2_1
	,:inputValueOverTime_3_1
	,:inputValueOverTime_4_1
	,:inputValueOverTime_5_1
	,:inputValueOverTime_6_1
	-- シフト_残業時間
	,:inputValueOverTime_0_0
	,:inputValueOverTime_1_0
	,:inputValueOverTime_2_0
	,:inputValueOverTime_3_0
	,:inputValueOverTime_4_0
	,:inputValueOverTime_5_0
	,:inputValueOverTime_6_0
	-- 勤怠_１か月残業時間_設定日数
	,:selectValueOverTimeSet_0
	,:selectValueOverTimeSet_1
	,:selectValueOverTimeSet_2
	,:selectValueOverTimeSet_3
	-- 勤怠_１か月残業時間_設定
	,:inputValueOverTimeSet_0
	,:inputValueOverTimeSet_1
	,:inputValueOverTimeSet_2
	,:inputValueOverTimeSet_3
	,:userId
	,:createDateTime
)
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", $data["patternCode"]);
        $stmt->bindStrValue("patternName", $data["patternName"]);
        for ($i = 0; $i <= 2; $i++) {
            for ($j = 0; $j <= 5; $j++) {
                $stmt->bindIntValue("inputValue_{$i}_{$j}", $data["inputValue_{$i}_{$j}"]);
            }
        }
        for ($i = 3; $i <= 6; $i++) {
            for ($j = 0; $j <= 2; $j++) {
                $stmt->bindIntValue("inputValue_{$i}_{$j}", $data["inputValue_{$i}_{$j}"]);
            }
        }
        for ($i = 0; $i <= 6; $i++) {
            for ($j = 0; $j <= 1; $j++) {
                $stmt->bindIntValue("inputValueOverTime_{$i}_{$j}", $data["inputValueOverTime_{$i}_{$j}"]);
            }
        }
        //TODO:昇順及び空白の下位

        //１ヶ月の残業時間警告設定日1～4の空白値を上詰めにする。
        $formattedArray = [];
        for ($i = 0; $i < 4; $i++) {
            if ($data["selectValueOverTimeSet_" . $i] !== "0") {
                $formattedArray[] = ["selectValueOverTimeSet" => $data["selectValueOverTimeSet_" . $i],
                                     "inputValueOverTimeSet"  => $data["inputValueOverTimeSet_" . $i]];
            }
        }

        for ($i = 0; $i < 4; $i++) {
            if ($i < count($formattedArray)) {
                $stmt->bindIntValue('selectValueOverTimeSet_' . $i, $formattedArray[$i]["selectValueOverTimeSet"]);
                $stmt->bindIntValue('inputValueOverTimeSet_' . $i, $formattedArray[$i]["inputValueOverTimeSet"]);
            } else {
                $stmt->bindIntValue('selectValueOverTimeSet_' . $i, 0);
                $stmt->bindIntValue('inputValueOverTimeSet_' . $i, 0);

            }
        }


        $stmt->bindStrValue("userId", $userId);
        $stmt->bindStrValue("createDateTime", $createDateTime);

        return $stmt->executeSql();
    }

    /**
     * [M_企業年変形月労働時間]データ削除
     *
     * @param array  $data           登録データ配列
     * @param string $createDateTime 更新日時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function deleteWorkTimeSetting(array $data, string $createDateTime)
    {
        $sql = <<<sql
DELETE FROM [dbo].[M_企業年変形月労働時間]
WHERE
	企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode
sql;
        if ($data["execMode"] === self::EXEC_MODE_INSERT || $data["execMode"] === self::EXEC_MODE_UPDATE) {
            $sql .= " AND EXISTS ( ";
            $sql .= "     SELECT ";
            $sql .= "         *  ";
            $sql .= "     FROM WM_企業年変形月労働時間2018 ";
            $sql .= "     WHERE ";
            $sql .= "         AspitID = :aspitId ";
            $sql .= "     AND 作成日時 = :createDateTime ";
            $sql .= "     AND M_企業年変形月労働時間.企業CD = WM_企業年変形月労働時間2018.企業CD ";
            $sql .= "     AND M_企業年変形月労働時間.変形詳細ﾊﾟﾀｰﾝCD = WM_企業年変形月労働時間2018.変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "     AND M_企業年変形月労働時間.年度 = WM_企業年変形月労働時間2018.年度 ";
            $sql .= "     AND M_企業年変形月労働時間.月 = WM_企業年変形月労働時間2018.月 ";
            $sql .= "     AND M_企業年変形月労働時間.留学生ﾌﾗｸﾞ = WM_企業年変形月労働時間2018.留学生ﾌﾗｸﾞ ";
            $sql .= "     ) ";
        }

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode", (int)$data["patternCode"]);
        if ($data["execMode"] === self::EXEC_MODE_INSERT || $data["execMode"] === self::EXEC_MODE_UPDATE) {
            $stmt->bindStrValue("aspitId", $this->getAspitID());
            $stmt->bindStrValue("createDateTime", $createDateTime);
        }

        $stmt->executeSql();
    }

    /**
     * [M_企業年変形月労働時間]データ登録
     *
     * @param array  $data           登録データ配列
     * @param string $userId         ユーザーID
     * @param string $createDateTime 更新日時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function insertWorkTimeSetting(array $data, string $userId, string $createDateTime)
    {
        $sql = <<<sql
INSERT INTO M_企業年変形月労働時間(
	 企業CD
	,変形詳細ﾊﾟﾀｰﾝCD
	,年度
	,月
	,留学生ﾌﾗｸﾞ
	,シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間
	,ﾕｰｻﾞID
	,更新日付
) 
SELECT 
	 企業CD
	,:patternCode_0
	,年度
	,月
	,留学生ﾌﾗｸﾞ
	,シフト_社員労働時間
	,シフト_PA労働時間
	,勤怠_社員労働時間
	,勤怠_PA労働時間
	,労基限度_社員労働時間
	,労基限度_PA労働時間
	,:userId
	,:createDateTime_0
FROM WM_企業年変形月労働時間2018 WITH(NOLOCK)
WHERE
	AspitID = :aspitId
AND 作成日時 = :createDateTime_1
AND 企業CD = :kigyoCode
AND 変形詳細ﾊﾟﾀｰﾝCD = :patternCode_1
AND 削除ﾌﾗｸﾞ = 0
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue("userId", $userId);
        $stmt->bindStrValue("aspitId", $this->getAspitID());
        $stmt->bindStrValue("createDateTime_0", $createDateTime);
        $stmt->bindStrValue("createDateTime_1", $createDateTime);
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());
        $stmt->bindIntValue("patternCode_0", $data["patternCode"]);
        $stmt->bindIntValue("patternCode_1", $data["patternCode"]);

        $stmt->executeSql();
    }

}
