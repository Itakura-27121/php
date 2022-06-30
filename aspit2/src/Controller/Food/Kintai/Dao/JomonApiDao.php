<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//App\Common
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「静紋」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.23 No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 益田
 * @version  Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 */
class JomonApiDao extends TimeRecorderDao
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

#region "各種静紋処理"

    /**
     * 静紋マスタ情報登録結果取得処理
     *
     * @param array $request 送信配列
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getSaveMJomonResultXml(array $request): array
    {
        $serverDate = $this->getServerDate();
        $tenpoCode = 0;
        $employeeCode = "0";

        try {
            // 表示用社員CDから社員CDを取得
            if ($request["DisplayEmployeeCode"] > 0) {
                $employeeCode = $this->selectRealEmployeeCode($request["KigyoCode"], $request["DisplayEmployeeCode"]);
            }

            // ①-1.削除処理
            $this->deleteMJomon($request["KigyoCode"], $employeeCode, $request["KeyCode"]);

            if ($employeeCode === "0") {
                // 静紋ﾊﾟｽﾜｰﾄﾞ用の店舗CD
                $tenpoCode = $this->selectMUserTenpoCode($request["KigyoCode"], $request["UserId"]);

                // 自店舗のﾊﾟｽﾜｰﾄﾞを削除
                $this->deleteMJomonPassword($request["KigyoCode"], $tenpoCode);
            }

            if ($request["InsertFlagString"] === "1") {
                if ($employeeCode === "0") {
                    // 自店舗のﾊﾟｽﾜｰﾄﾞを登録
                    $this->insertMJomonPassword($request, $tenpoCode, $serverDate);
                } else {

                    // 従業員の静紋を登録
                    $this->insertMJomon($request, $employeeCode, $serverDate);

                    // 更新日付は従業員単位で一律更新
                    $this->updateMJomon($request, $employeeCode, $serverDate);
                }
            }

            if ($employeeCode !== "0") {
                //Z_従業員情報更新管理の更新処理
                $this->deleteInsertEmployeeInfoManagement($request["KigyoCode"], $employeeCode, $serverDate);
            }


            $data = ['ResultFlag' => "1"];
        } catch (AspitDatabaseException $e) {
            $data = ['ResultFlag' => "0"];
        }

        return $data;
    }

    /**
     * 静紋ﾊﾟｽﾜｰﾄﾞ用の店舗CDを取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $userId    ユーザーID
     * @return string
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectMUserTenpoCode(string $kigyoCode, string $userId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [店舗CD]
FROM [M_ユーザ]
WHERE
    [企業CD] = :kigyoCode
AND [ﾕｰｻﾞID] = :userId
AND [利用者区分] <> 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('userId', $userId);
        return $stmt->selectFirstData();
    }

    /**
     * 静紋ﾊﾟｽﾜｰﾄﾞの参照
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string
     * @throws AspitDatabaseException
     */
    public function selectMJomonPassword(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = 'SELECT [ﾊﾟｽﾜｰﾄﾞ] FROM [M_静紋ﾊﾟｽﾜｰﾄﾞ] WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 静紋ﾊﾟｽﾜｰﾄﾞの削除
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return int
     * @throws AspitDatabaseException
     */
    public function deleteMJomonPassword(string $kigyoCode, string $tenpoCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_静紋ﾊﾟｽﾜｰﾄﾞ]
WHERE
	[dbo].[M_静紋ﾊﾟｽﾜｰﾄﾞ].[企業CD] = :kigyoCode
AND [dbo].[M_静紋ﾊﾟｽﾜｰﾄﾞ].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->executeSql();
    }

    /**
     * 静紋ﾊﾟｽﾜｰﾄﾞの登録
     *
     * @param array  $request    送信配列
     * @param string $tenpoCode  店舗CD
     * @param string $serverDate サーバー日付
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertMJomonPassword(array $request, string $tenpoCode, string $serverDate): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_静紋ﾊﾟｽﾜｰﾄﾞ (
	 企業CD
	,店舗CD
	,ﾊﾟｽﾜｰﾄﾞ
	,ﾕｰｻﾞID
	,更新日付
) VALUES (
	 :kigyoCode
	,:tenpoCode
	,:password
	,:userId
	,:updateDate
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $request["KigyoCode"]);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('password', $request["JomonCode"]);
        $stmt->bindStrValue('userId', $request["UserId"]);
        $stmt->bindStrValue('updateDate', $serverDate);
        return $stmt->executeSql();
    }

    /**
     * 静紋情報削除
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $keyCode      キーCD
     * @return int
     * @throws AspitDatabaseException
     */
    public function deleteMJomon(string $kigyoCode, string $employeeCode, string $keyCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_静紋]
WHERE
	[dbo].[M_静紋].[企業CD] = :kigyoCode
AND [dbo].[M_静紋].[社員CD] = :employeeCode
AND [dbo].[M_静紋].[KeyCD] = :keyCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('keyCode', $keyCode);
        return $stmt->executeSql();
    }

    /**
     * 静紋情報登録
     *
     * @param array  $request      送信配列
     * @param string $employeeCode 社員CD
     * @param string $serverDate   サーバー日付
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertMJomon(array $request, string $employeeCode, string $serverDate): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_静紋 (
	 企業CD
	,社員CD
	,KeyCD
	,静紋CD
	,更新日付
) VALUES (
	 :kigyoCode
	,:employeeCode
	,:keyCode
	,:jomonCode
	,:updateDate
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $request["KigyoCode"]);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('keyCode', $request["KeyCode"]);
        $stmt->bindStrValue('jomonCode', $request["JomonCode"]);
        $stmt->bindStrValue('updateDate', $serverDate);
        return $stmt->executeSql();
    }

    /**
     * 従業員単位でM_静紋の更新日付を更新
     *
     * @param array  $request      送信配列
     * @param string $employeeCode 社員CD
     * @param string $serverDate   サーバー日付
     * @return int
     * @throws AspitDatabaseException
     */
    public function updateMJomon(array $request, string $employeeCode, string $serverDate): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_静紋
SET
    更新日付 = :updateDate
WHERE
    企業CD = :kigyoCode
AND 社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $request["KigyoCode"]);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('updateDate', $serverDate);
        return $stmt->executeSql();
    }

    /**
     * 従業員の静紋情報XML取得
     *
     * @param array $request 送信配列
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getEmployeeJomonDataResultXml(array $request): array
    {
        // 表示用社員CDから社員CDを取得
        $employeeCode = $this->selectRealEmployeeCode($request["KigyoCode"], $request["DisplayEmployeeCode"]);

        // ユーザ静紋情報取得
        $list = $this->selectEmployeeJomonData($request["KigyoCode"], $request["TenpoCode"], $employeeCode, $request["Today"]);
        $result = [];
        for ($i = 0; $i < count($list); $i++) {
            $result[] = [
                'SelectMShainMJomon' => [
                    'DisplayEmployeeCode' => $list[$i]["表示用社員CD"],
                    'EmployeeName'        => $list[$i]["氏名"],
                    'KeyCode'             => $list[$i]["KeyCD"],
                    'JomonCode'           => $list[$i]["静紋CD"],
                ]
            ];
        }
        return $result;
    }

    /**
     * 従業員の静紋情報取得
     *
     * @param string $kigyoCode    企業CD
     * @param string $tenpoCode    店舗CD
     * @param string $employeeCode 社員CD
     * @param string $today        本日日付
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectEmployeeJomonData(string $kigyoCode, string $tenpoCode, string $employeeCode, string $today): array
    {
        //SQL構築
        $sql = " SELECT ";
        $sql .= " 	   M_社員.表示用社員CD ";
        $sql .= "     ,M_社員.氏名 ";
        $sql .= "     ,ISNULL(M_静紋.KeyCD, 0) AS KeyCD ";
        $sql .= "     ,M_静紋.静紋CD ";
        $sql .= " FROM ";
        $sql .= "     ( ";
        $sql .= "         SELECT ";
        $sql .= "             DISTINCT M_社員.*  ";
        $sql .= "         FROM [M_社員] AS M_社員 WITH(NOLOCK)  ";
        $sql .= " 		INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)  ";
        $sql .= " 		ON ";
        $sql .= " 		    M_社員.企業CD = TMP_店舗別勤怠基本.企業CD ";
        $sql .= " 		AND CASE WHEN M_社員.新店舗開始日 > :today_1 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD ";
        $sql .= "         LEFT JOIN ( ";
        $sql .= $this->getSelectedOuenTenpoSubQuery("prefix");
        $sql .= "         ) AS 従業員別応援先店舗  ";
        $sql .= "         ON ";
        $sql .= "             M_社員.企業CD = 従業員別応援先店舗.企業CD  ";
        $sql .= "         AND M_社員.社員CD = 従業員別応援先店舗.社員CD  ";
        $sql .= "         WHERE ";
        $sql .= "             M_社員.企業CD =  :kigyoCode_1 ";
        $sql .= " 		AND DATEADD(DAY , -1 * TMP_店舗別勤怠基本.入社前猶予期間 ,CONVERT(DATETIME ,M_社員.入社年月日 ,120)) <= CONVERT(DATETIME, :today_2 ,120) ";
        $sql .= " 		AND (   ";
        $sql .= " 		        CASE WHEN (ISNULL(M_社員.退社年月日, '') = '' OR M_社員.退社年月日 = '9999/99/99') THEN CONVERT(DATETIME, :today_3 ,120) ";
        $sql .= " 		        ELSE DATEADD(DAY ,TMP_店舗別勤怠基本.退社後猶予期間 ,CONVERT(DATETIME ,M_社員.退社年月日 ,120))  ";
        $sql .= " 		        END >= CONVERT(DATETIME, :today_4 ,120) ";
        $sql .= " 		    ) ";
        $sql .= " 		AND ( ";
        $sql .= " 		        CASE WHEN M_社員.新店舗開始日 > :today_5 ";
        $sql .= " 		             THEN M_社員.店舗CD ";
        $sql .= " 		             ELSE M_社員.新店舗CD ";
        $sql .= " 		        END = :tenpoCode_1 ";
        $sql .= " 		    OR  ( ";
        $sql .= " 		            M_社員.応援区分 = 1 ";
        $sql .= "                 AND :tenpoCode_2 IN (ISNULL(従業員別応援先店舗.応援先店舗CD, :tenpoCode_3)) ";
        $sql .= " 		        ) ";
        $sql .= " 		    ) ";
        $sql .= "     ) M_社員  ";
        $sql .= " LEFT JOIN M_静紋 ";
        $sql .= " ON ";
        $sql .= "     M_社員.企業CD = M_静紋.企業CD ";
        $sql .= " AND M_社員.社員CD = M_静紋.社員CD ";
        $sql .= " WHERE ";
        $sql .= "     M_社員.企業CD = :kigyoCode_2 ";
        $sql .= " AND M_社員.社員CD = :employeeCode_1 ";
        $sql .= " ORDER BY ";
        $sql .= "     M_静紋.KeyCD ";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $kigyoCode, $today, $employeeCode);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        $stmt->bindStrValue('today_1', $today);
        $stmt->bindStrValue('today_2', $today);
        $stmt->bindStrValue('today_3', $today);
        $stmt->bindStrValue('today_4', $today);
        $stmt->bindStrValue('today_5', $today);

        return $stmt->selectArrayData();
    }

    /**
     * 従業員の表示情報XML取得
     *
     * @param array $request 送信配列
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getEmployeeDataResultXml(array $request): array
    {
        // ユーザ情報取得
        $data = $this->selectEmployeeData($request["KigyoCode"], $request["EmployeeCode"]);
        return [
            'EmployeeCode'        => $data["社員CD"],
            'DisplayEmployeeCode' => $data["表示用社員CD"],
            'EmployeeName'        => $data["氏名"],
        ];
    }

    /**
     * 従業員の静紋情報取得
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    private function selectEmployeeData(string $kigyoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
	 社員CD
	,表示用社員CD
	,氏名
FROM M_社員
WHERE
	企業CD = :kigyoCode
AND 社員CD = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);

        return $stmt->selectFirstRow();
    }


#endregion

}
