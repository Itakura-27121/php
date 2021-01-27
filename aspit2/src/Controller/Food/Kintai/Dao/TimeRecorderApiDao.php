<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「Xmlテスト」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.23 No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 益田
 * @version  Rev 19.3.11 No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version  Rev 19.4.17 No.17_089 勤怠大改修PJ_3次（s-682） 静紋パスワード不具合修正 by 力久
 * @version  Rev 19.11.6 保守対応・selectEmployeeList()からselectCurrentEmployeeList()にしSQL大幅改造 by 吉村
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 21.1.27  【保守対応】No.225 タイムレコーダーが起動しない by 松尾
 */
class TimeRecorderApiDao extends BaseKintaiDao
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

#region "起動時ﾛｸﾞｵﾝ"

    /**
     * ユーザーログオン情報取得
     *
     * @return array
     */
    public function getUserLogonAspitConfigResultXml(): array
    {
        // ユーザ情報取得（企業・店舗情報取得）
        $sessionData = $this->getAspitSession();
        $result = [
            'KigyoCode' => $sessionData->workComCode(),
            'TenpoCode' => $sessionData->workBrcCode(),
            'UserID'    => $sessionData->logonUserId(),
        ];

        return $result;
    }

#endregion

#region "マスタ取得"

    /**
     * M_企業マスタXML用配列取得
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getKigyoMasterXml(string $kigyoCode): array
    {
        // マスタデータ取得
        $data = $this->selectMKigyo($kigyoCode);
        $result = [
            'KigyoCode'      => $data["企業CD"],
            'KigyoName'      => $this->makeStringForXml($data["企業名称"]),
            'KigyoShortName' => $this->makeStringForXml($data["企業略称"]),
        ];

        return $result;
    }

    /**
     * M_企業マスタ情報取得
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    private function selectMKigyo(string $kigyoCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
	 [企業CD]
	,[企業名称]
	,[企業略称]
FROM [M_企業]
WHERE
	[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * M_店舗マスタXML用配列取得
     *
     * @param $kigyoCode string  企業CD
     * @param $tenpoCode string  店舗CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getTenpoMasterXml(string $kigyoCode, string $tenpoCode): array
    {
        // マスタデータ取得
        $data = $this->selectMTenpo($kigyoCode, $tenpoCode);
        $result = [
            'KigyoCode' => $data["企業CD"],
            'TenpoCode' => $data["店舗CD"],
            'TenpoName' => $this->makeStringForXml($data["店舗名称"]),
        ];

        return $result;
    }

    /**
     * M_店舗マスタ情報取得
     *
     * @param $kigyoCode string  企業CD
     * @param $tenpoCode string  店舗CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    private function selectMTenpo(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
	 [企業CD]
	,[店舗CD]
	,[店舗名称]
FROM [M_店舗]
WHERE
    [企業CD] = :kigyoCode
AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * M_部署マスタ（店舗部署）XML用配列取得
     *
     * @param $kigyoCode string  企業CD
     * @param $tenpoCode string  店舗CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getBushoMasterXml(string $kigyoCode, string $tenpoCode): array
    {
        // マスタデータ取得
        $list = $this->selectBushoList($kigyoCode, $tenpoCode);
        if (count($list) <= 0) {
            // 部署が存在しない場合は例外を投げる
            throw new AspitNoRecordException();
        }
        $result = [];
        for ($i = 0; $i < count($list); $i++) {
            $result[] = [
                'MBusho' => [
                    'KigyoCode' => $list[$i]["企業CD"],
                    'TenpoCode' => $list[$i]["店舗CD"],
                    'BushoCode' => $list[$i]["部署CD"],
                    'BushoName' => $this->makeStringForXml($list[$i]["部署名称"]),
                ]
            ];
        }

        return $result;
    }

    /**
     * タイムレコーダーメッセージマスタXML用配列取得
     *
     * @param $list array マスタデータ
     * @return array
     *
     */
    public function getTimeRecorderMessageMasterXml(array $list): array
    {
        if (count($list) <= 0) {
            return ['TimeRecorderMessage' => []];
        }
        $result = [];
        for ($i = 0; $i < count($list); $i++) {
            $result[] = [
                'TimeRecorderMessage' => [
                    'KigyoCode' => $list[$i]["kigyoCode"],
                    'TenpoCode' => $list[$i]["tenpoCode"],
                    'MessageCode' => $list[$i]["messageCode"],
                    'Message' => $list[$i]["message"],
                ]
            ];
        }

        return $result;
    }

    /**
     * M_部署マスタ（店舗部署）情報取得
     *
     * @param $kigyoCode string  企業CD
     * @param $tenpoCode string  店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectBushoList(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
	 TMP.[部署CD]
	,TMP.[部署名称]
	,TMP.[企業CD]
	,TMP.[店舗CD]
FROM (
	SELECT
		 [M_部署].[部署CD]
		,[M_部署].[部署名称]
		,[M_部署].[企業CD]
		,[TMP_店舗別勤怠基本].[店舗CD]
		,MIN(CASE WHEN [TMP_店舗別勤怠基本].[部署管理単位] = 1
				  THEN ISNULL(CONVERT(numeric, [M_店舗部署設定].[部署表示順]), 99999)
		 		  ELSE 0
		 	END) AS 部署表示順
	FROM [M_部署] WITH(NOLOCK)
	INNER JOIN [TMP_店舗別勤怠基本] WITH (NOLOCK)
	ON
		[TMP_店舗別勤怠基本].[企業CD] = [M_部署].企業CD
	AND [TMP_店舗別勤怠基本].[店舗CD] = :tenpoCode
	LEFT JOIN [M_店舗部署設定] WITH (NOLOCK)
	ON
		[M_店舗部署設定].[企業CD] = [M_部署].企業CD
	AND [M_店舗部署設定].[店舗CD] = [TMP_店舗別勤怠基本].店舗CD
	AND [M_店舗部署設定].[部署CD] = [M_部署].[部署CD]
	WHERE
		(ISNULL([TMP_店舗別勤怠基本].[部署管理単位],0) = 0 OR [M_店舗部署設定].[部署表示順] IS NOT NULL)
	AND [M_部署].企業CD = :kigyoCode
	GROUP BY
		 [M_部署].[部署CD]
		,[M_部署].[部署名称]
		,[M_部署].[企業CD]
		,[TMP_店舗別勤怠基本].[店舗CD]
) AS TMP
ORDER BY
     TMP.部署表示順
    ,TMP.[部署CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectArrayData();
    }

    /**
     * M_静紋マスタXML取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function getJomonMasterXml(string $kigyoCode, string $tenpoCode): array
    {
        // マスタデータ取得
        $list = $this->selectMJomon($kigyoCode, $tenpoCode);
        $result = [];
        for ($i = 0; $i < count($list); $i++) {
            $result[] = [
                'MJomon' => [
                    'KigyoCode'           => $list[$i]["企業CD"],
                    'EmployeeCode'        => $list[$i]["社員CD"],
                    'DisplayEmployeeCode' => $list[$i]["表示用社員CD"],
                    'KeyCode'             => $list[$i]["KeyCd"],
                    'JomonCode'           => $list[$i]["静紋CD"],
                ]
            ];
        }
        $data = $this->selectMJomonPassword($kigyoCode, $tenpoCode);
        $result[] = [
            'MJomon' => [
                'KigyoCode'           => $data["企業CD"],
                'EmployeeCode'        => $data["社員CD"],
                'DisplayEmployeeCode' => $data["表示用社員CD"],
                'KeyCode'             => $data["KeyCd"],
                'JomonCode'           => $this->getMaskedEmployeePassword($data["静紋CD"]),
            ]
        ];

        return $result;
    }

    /**
     * M_静紋マスタ情報取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectMJomon(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
     M_静紋.企業CD
    ,M_静紋.社員CD
    ,M_社員.表示用社員CD
    ,M_静紋.KeyCd
    ,M_静紋.静紋CD
    ,M_静紋.更新日付
FROM M_静紋 WITH(NOLOCK)
INNER JOIN M_社員 WITH(NOLOCK)
ON
	M_社員.企業CD = M_静紋.企業CD
AND M_社員.社員CD = M_静紋.社員CD
INNER JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
ON
	TMP_店舗別勤怠基本.企業CD = M_社員.企業CD
AND TMP_店舗別勤怠基本.店舗CD = (CASE WHEN M_社員.新店舗開始日 <= :systemDate_1 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END)
LEFT JOIN M_店舗詳細 WITH(NOLOCK)
ON
	M_店舗詳細.企業CD = M_静紋.企業CD
AND M_店舗詳細.店舗CD = (CASE WHEN M_社員.新店舗開始日 <= :systemDate_2 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END)
LEFT JOIN M_企業修正 WITH(NOLOCK)
ON
	M_企業修正.企業CD = M_静紋.企業CD
WHERE
	M_静紋.企業CD = :kigyoCode_1
AND M_静紋.社員CD IN
	(
		SELECT
			M_社員.社員CD
		FROM M_店舗 WITH(NOLOCK)
		LEFT JOIN M_社員 WITH(NOLOCK)
		ON
			M_社員.企業CD = M_店舗.企業CD
		LEFT JOIN M_従業員別応援先店舗 WITH(NOLOCK)
		ON
			M_従業員別応援先店舗.企業CD = M_社員.企業CD
		AND M_従業員別応援先店舗.社員CD = M_社員.社員CD
		WHERE
			M_店舗.企業CD = :kigyoCode_2
		AND (
				(
					NOT (CASE WHEN M_社員.新店舗開始日 <= :systemDate_3
							  THEN M_社員.新店舗CD
							  ELSE M_社員.店舗CD
						 END = :tenpoCode_1
						)
				AND NOT (CASE WHEN M_社員.新店舗開始日 <= :systemDate_4
							  THEN M_社員.新店舗CD
							  ELSE M_社員.店舗CD
						 END = :tenpoCode_2
						 AND M_社員.社員区分 = 0
						)
				AND     (ISNULL(M_従業員別応援先店舗.応援先店舗CD, M_店舗.店舗CD) = :tenpoCode_3
						 OR
							CASE WHEN M_社員.新店舗開始日 <= :systemDate_5
								 THEN M_社員.新店舗CD
								 ELSE M_社員.店舗CD
							END = :tenpoCode_4
						)
				AND M_社員.応援区分 = 1
				)
				OR
				(
					CASE WHEN M_社員.新店舗開始日 <= :systemDate_6
						  THEN M_社員.新店舗CD
						  ELSE M_社員.店舗CD
					END = :tenpoCode_5
				)
			)
		AND DATEADD(DAY , -1 * TMP_店舗別勤怠基本.入社前猶予期間 ,CONVERT(DATETIME ,M_社員.入社年月日 ,120)) <= CONVERT(DATETIME, :systemDate_7 ,120)
		AND (
				CASE WHEN (ISNULL(M_社員.退社年月日, '') = '' OR M_社員.退社年月日 = '9999/99/99')
					 THEN CONVERT(DATETIME, :systemDate_8 ,120)
					 ELSE DATEADD(DAY ,TMP_店舗別勤怠基本.退社後猶予期間 ,CONVERT(DATETIME ,M_社員.退社年月日 ,120))
				END >= CONVERT(DATETIME, :systemDate_9 ,120)
			)
	)
AND (CASE WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付<>'9999/99/99'
		  THEN CONVERT(VARCHAR,DATEADD(MONTH,M_企業修正.終了店舗表示期間,M_店舗詳細.ASPITﾃﾞｰﾀ終了日付),111)
		  ELSE '9999/99/99'
	 END) >= :systemDate_10
UNION
SELECT 
	 :kigyoCode_3
	,999999999 AS 社員CD
	,999999999 AS 表示用社員CD
	,KeyCd
	,静紋CD
	,更新日付
FROM M_静紋 WITH(NOLOCK)
WHERE
	企業CD = 0
AND 社員CD = 0
SQL;

        //プリペアドステートメント
        $systemDate = date_create("now")->format("Y/m/d");
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_4', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_5', $tenpoCode);
        $stmt->bindStrValue('systemDate_1', $systemDate);
        $stmt->bindStrValue('systemDate_2', $systemDate);
        $stmt->bindStrValue('systemDate_3', $systemDate);
        $stmt->bindStrValue('systemDate_4', $systemDate);
        $stmt->bindStrValue('systemDate_5', $systemDate);
        $stmt->bindStrValue('systemDate_6', $systemDate);
        $stmt->bindStrValue('systemDate_7', $systemDate);
        $stmt->bindStrValue('systemDate_8', $systemDate);
        $stmt->bindStrValue('systemDate_9', $systemDate);
        $stmt->bindStrValue('systemDate_10', $systemDate);
        return $stmt->selectArrayData();
    }

    /**
     * M_静紋パスワード情報取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectMJomonPassword(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
	 企業CD
	,0 AS 社員CD
	,0 AS 表示用社員CD
	,0 AS KeyCd
	,ﾊﾟｽﾜｰﾄﾞ AS 静紋CD
	,更新日付
FROM M_静紋ﾊﾟｽﾜｰﾄﾞ WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
SQL;

        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                "企業CD"    => "0",
                "社員CD"    => "0",
                "表示用社員CD" => "0",
                "KeyCd"   => "0",
                "静紋CD"    => "",
                "更新日付"    => "",
            ];
        }
    }

    /**
     * XML用文字列を作成（ & < > をそれぞれ ＆ ＜ ＞ に変換する）
     * \aspit\food\common_t\localapp\common_vbs.asp の cfMakeStringForXml() を移植
     *
     * @param string $value 変換する文字列
     * @return string 変換後文字列
     */
    private function makeStringForXml(string $value): string
    {
        $value = str_replace('&', '＆', $value);
        $value = str_replace('<', '＜', $value);
        $value = str_replace('>', '＞', $value);
        return $value;
    }

#endregion

#region "社員情報取得"

    /**
     * 社員マスタXML取得
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $updateDateTime ローカル更新日付
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getEmployeeListXml(string $kigyoCode, string $tenpoCode, string $updateDateTime): array
    {
        $date = $this->selectEmployeeListLastUpdateDate($kigyoCode, $tenpoCode);
        $result = [];
        if ($date === "" || $date > $updateDateTime) {
            // サーバー最新日付がない OR サーバー最新日付 > ローカル最新日付の場合にデータ取得
            $list = $this->selectCurrentEmployeeList($kigyoCode, $tenpoCode);
            if (count($list) <= 0) {
                // 選択可能な社員が存在しない場合は例外を投げる
                throw new AspitNoRecordException();
            }
            for ($i = 0; $i < count($list); $i++) {
                /** @noinspection SpellCheckingInspection 「KobetsuJoho」はI/O用キーのため */
                $result[] = [
                    'MShain' => [
                        'KigyoCode'               => $list[$i]["企業CD"],
                        'EmployeeCode'            => $list[$i]["社員CD"],
                        'DisplayEmployeeCode'     => $list[$i]["表示用社員CD"],
                        'EmployeeKubun'           => $list[$i]["社員区分"],
                        'EmployeeName'            => $list[$i]["氏名"],
                        'EmployeeKanaName'        => $list[$i]["ｶﾅ氏名"],
                        'TenpoCode'               => $list[$i]["店舗CD"],
                        'BushoCode'               => $list[$i]["部署CD"],
                        'KobetsuJoho'             => $this->getMaskedEmployeePassword($list[$i]["ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ"]),
                        'InTimeRoundMinute'       => $list[$i]["出勤時間まるめ分"],
                        'OutTimeRoundMinute'      => $list[$i]["退勤時間まるめ分"],
                        'RestTimeRoundMinute'     => $list[$i]["休憩時間まるめ分"],
                        'StoreInTimeRoundMinute'  => $list[$i]["応援開始時間まるめ分"],
                        'StoreOutTimeRoundMinute' => $list[$i]["応援終了時間まるめ分"],
                        'OuenKubun'               => $list[$i]["応援区分"],
                        'LastUpdateTime'          => $date,
                    ]
                ];
            }
        }

        return $result;
    }

    /**
     * ﾀｲﾑﾚｺｰﾀﾞｰパスワードマスキング
     *
     * @param string $password
     * @return string
     */
    public function getMaskedEmployeePassword(string $password)
    {
        $passwordLength = strlen($password);

        $ret = "";
        $ret .= $this->getRandomString(3);
        $ret .= strlen($password);
        $ret .= $this->getRandomString(8);

        // 1文字目
        if ($passwordLength > 0) {
            $ret .= substr($password, 0, 1);
        }
        $ret .= $this->getRandomString(3);

        // 2文字目
        if ($passwordLength > 1) {
            $ret .= substr($password, 1, 1);
        }
        $ret .= $this->getRandomString(6);

        // 3文字目
        if ($passwordLength > 2) {
            $ret .= substr($password, 2, 1);
        }
        $ret .= $this->getRandomString(2);

        // 4文字目
        if ($passwordLength > 3) {
            $ret .= substr($password, 3, 1);
        }
        $ret .= $this->getRandomString(7);

        // 5文字目
        if ($passwordLength > 4) {
            $ret .= substr($password, 4, 1);
        }
        $ret .= $this->getRandomString(4);

        // 6文字目
        if ($passwordLength > 5) {
            $ret .= substr($password, 5, 1);
        }
        $ret .= $this->getRandomString(5);

        // 7文字目
        if ($passwordLength > 6) {
            $ret .= substr($password, 6, 1);
        }
        $ret .= $this->getRandomString(1);

        // 8文字目
        if ($passwordLength > 7) {
            $ret .= substr($password, 7, 1);
        }

        return $ret;
    }

    /**
     * ランダム文字列を返す
     *
     * @param int $length 文字数
     * @return string
     */
    private function getRandomString(int $length)
    {
        $ret = "";

        // マスキング用文字列
        /** @noinspection SpellCheckingInspection マスキング用文字列のため */
        $lower = "qwertyuiopasdfghjklzxcvbnm";
        /** @noinspection SpellCheckingInspection マスキング用文字列のため */
        $upper = "QWERTYUIOPASDFGHJKLZXCVBNM";
        $number = "123456789";
        $sign = "-^;.!#$=+_";
        $maskString = preg_split("//u", $lower . $upper . $number . $sign, -1, PREG_SPLIT_NO_EMPTY);

        for ($i = 0; $i < $length; $i++) {
            $ret .= $maskString[rand(0, count($maskString) - 1)];
        }

        return $ret;
    }

    /**
     * 更新日付を取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string
     * @throws AspitDatabaseException
     */
    private function selectEmployeeListLastUpdateDate(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
      ISNULL(更新日付,'') AS 更新日付
FROM Z_従業員情報更新管理
WHERE
    企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);

            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);

            $date = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $date = "";
        }

        return $date;
    }


    /**
     * システム日付時点の従業員リスト（応援含む）取得処理。
     *
     * 当初は、TimeRecorderDao->selectEmployeeList()、selectTimeRecorderDisplayData()を参考に作成。
     * Rev 19.11.6で大幅にSQLを改造。
     * selectEmployeeList()からselectCurrentEmployeeList()に。
     * getSelectedOuenTenpoSubQuery()を利用していたが、無駄なテーブル参照があったため排除。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectCurrentEmployeeList(string $kigyoCode, string $tenpoCode): array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
     CASE WHEN [M_社員].[店舗CD] = :tenpoCode_01 THEN 0 ELSE 1 END AS 応援区分
    ,[M_社員].[企業CD]
    ,[M_社員].[社員CD]
    ,[M_社員].[表示用社員CD]
    ,CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END AS 店舗CD
    ,CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END AS 部署CD
    ,[M_社員].[氏名]
    ,[M_社員].[ｶﾅ氏名]
    ,[M_社員].[社員区分]
    ,CASE [M_社員].[社員区分]
     WHEN 0 THEN '社員'
     WHEN 1 THEN 'Ｐ'
     WHEN 2 THEN 'Ａ'
     END AS 社員区分text
    ,ISNULL([M_社員].[ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ], '') AS ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ
    ,TMP_店舗別勤怠基本_ログオン店舗.[休憩ﾎﾞﾀﾝ表示区分] AS 休憩ﾎﾞﾀﾝ表示区分
    ,[TMP_店舗別勤怠基本].[出勤時間まるめ分] AS 出勤時間まるめ分
    ,[TMP_店舗別勤怠基本].[休憩時間まるめ分] AS 休憩時間まるめ分
    ,[TMP_店舗別勤怠基本].[退勤時間まるめ分] AS 退勤時間まるめ分
    ,CASE
     WHEN [TMP_店舗別勤怠基本].[応援時間まるめ適用区分] = 2 AND (CASE WHEN [M_社員].[社員区分] = 0 THEN [TMP_店舗別勤怠基本].[勤怠応援区分] ELSE [TMP_店舗別勤怠基本].[勤怠応援区分PA] END) = 1
     THEN [TMP_店舗別勤怠基本].[休憩時間まるめ分]
     ELSE [TMP_店舗別勤怠基本].[出勤時間まるめ分]
     END AS 応援開始時間まるめ分
    ,CASE
     WHEN [TMP_店舗別勤怠基本].[応援時間まるめ適用区分] = 2 AND (CASE WHEN [M_社員].[社員区分] = 0 THEN [TMP_店舗別勤怠基本].[勤怠応援区分] ELSE [TMP_店舗別勤怠基本].[勤怠応援区分PA] END) = 1
     THEN [TMP_店舗別勤怠基本].[休憩時間まるめ分]
     ELSE [TMP_店舗別勤怠基本].[退勤時間まるめ分]
     END AS 応援終了時間まるめ分
    FROM [M_社員] WITH(NOLOCK)
   INNER JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
      ON [TMP_店舗別勤怠基本].[企業CD] = [M_社員].[企業CD]
     AND CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END = [TMP_店舗別勤怠基本].[店舗CD]
   INNER JOIN [TMP_店舗別勤怠基本]
      AS TMP_店舗別勤怠基本_ログオン店舗 WITH(NOLOCK)
      ON TMP_店舗別勤怠基本_ログオン店舗.[企業CD] = :kigyoCode_11
     AND TMP_店舗別勤怠基本_ログオン店舗.[店舗CD] = :tenpoCode_11
   WHERE [M_社員].[企業CD] = :kigyoCode_21
     AND [M_社員].[入社年月日] <= CONVERT(VARCHAR, DATEADD(DAY, [TMP_店舗別勤怠基本].[入社前猶予期間], GETDATE()), 111)
     AND ISNULL([M_社員].[退社年月日], '9999/99/99') >= CONVERT(VARCHAR, DATEADD(DAY, -1 * [TMP_店舗別勤怠基本].[退社後猶予期間], GETDATE()), 111)
     AND
    (
        CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END = :tenpoCode_21
         OR 
        (
            [M_社員].[応援区分] = 1
             AND
            (
                EXISTS
                (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
                  WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
                    AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
                    AND [M_従業員別応援先店舗].[応援先店舗CD] = :tenpoCode_22
                )
                 OR 
                EXISTS
                (SELECT * FROM [M_店舗別応援先店舗] WITH(NOLOCK)
                  WHERE [M_店舗別応援先店舗].[企業CD] = [M_社員].[企業CD]
                    AND [M_店舗別応援先店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
                    AND [M_店舗別応援先店舗].[応援先店舗CD] = :tenpoCode_23
                    AND NOT EXISTS
                        (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
                          WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
                            AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
                        )
                )
                 OR 
                (
                    NOT EXISTS
                        (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
                          WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
                            AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
                        )
                        AND
                    NOT EXISTS
                        (SELECT * FROM [M_店舗別応援先店舗] WITH(NOLOCK)
                          WHERE [M_店舗別応援先店舗].[企業CD] = [M_社員].[企業CD]
                            AND [M_店舗別応援先店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
                        )
                )
            )
        )
    )
    ORDER BY
     CASE WHEN [M_社員].[店舗CD] = :tenpoCode_24 THEN 0 ELSE 1 END
    ,[M_社員].[ｶﾅ氏名]
    ,[M_社員].[表示用社員CD]
SQL;
        //メモ：SQLのWHERE句の大きなORは
        //・所属店舗の従業員
        //・応援先の従業員
        //  ・[M_従業員別応援先店舗]で応援先店舗が対象店舗の応援先従業員
        //  ・[M_店舗別応援先店舗]で応援先店舗が対象店舗の応援先従業員
        //  ・[M_従業員別応援先店舗]や[M_店舗別応援先店舗]の制限がないの応援先従業員
        //を意味する。

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_11', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_21', $kigyoCode);
        $stmt->bindStrValue('tenpoCode_01', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_11', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_21', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_22', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_23', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_24', $tenpoCode);

        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 前日の退勤打刻アラートの必要有無を取得
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $targetDate   年月日
     * @return string true:前日退勤データ無し(メッセージ必要) / false:前日退勤データ有 or 前日勤怠データ無し or 既に当日勤怠あり
     * @throws AspitDatabaseException
     */
    public function selectNeedAlertYesterdayOutDakoku(string $kigyoCode, string $employeeCode, string $targetDate)
    {
        // 当日勤怠を取得
        $sql = <<<SQL
SELECT
    B_勤怠実績F.社員CD
FROM B_勤怠実績F
WHERE
    B_勤怠実績F.企業CD = :kigyoCode_1
AND B_勤怠実績F.社員CD = :employeeCode
AND CONVERT(DATETIME, B_勤怠実績F.年月日 ,120) = DATEADD(DAY ,1 ,CONVERT(DATETIME ,:targetDate ,120))
AND B_勤怠実績F.勤務区分 IN (
        SELECT
            VM_勤怠基本勤務区分設定2018.区分
        FROM [VM_勤怠基本勤務区分設定2018]
        WHERE
            VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_2
        AND VM_勤怠基本勤務区分設定2018.種別 = 0
    )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        if ($stmt->selectExistData()) {
            // 当日打刻ﾃﾞｰﾀ有り：判断処理不要
            return false;
        }

        // 前日勤怠を取得
        $sql = <<<SQL
SELECT
    B_勤怠実績F.社員CD
FROM B_勤怠実績F
WHERE
    B_勤怠実績F.企業CD = :kigyoCode_1
AND B_勤怠実績F.社員CD = :employeeCode
AND B_勤怠実績F.年月日 = :targetDate
AND B_勤怠実績F.勤務区分 IN (
        SELECT
            VM_勤怠基本勤務区分設定2018.区分
        FROM [VM_勤怠基本勤務区分設定2018]
        WHERE
            VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_2
        AND VM_勤怠基本勤務区分設定2018.種別 = 0
    )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        if (!$stmt->selectExistData()) {
            // 昨日打刻ﾃﾞｰﾀ無し：判断処理不要
            return false;
        }

        // 前日勤怠の退勤の有無を取得
        $sql = <<<SQL
SELECT
    B_勤怠実績F.社員CD
FROM B_勤怠実績F
LEFT JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
ON
    B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD
AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分
WHERE
    B_勤怠実績F.企業CD = :kigyoCode
AND B_勤怠実績F.社員CD = :employeeCode
AND B_勤怠実績F.年月日 = :targetDate
AND ISNULL(B_勤怠実績F.打刻退勤時間 ,'') = ''
AND ISNULL(B_勤怠実績F.退勤時間 ,'') = ''
AND VM_勤怠基本勤務区分設定2018.種別 = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        return $stmt->selectExistData();
    }

#endregion


}
