<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Kintai\Tbf080Controller;

/**
 * 「勤怠締」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.6.22  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 by 吉村
 * @version  Rev 22.10.5  V2A9-317 勤怠締めの改修2件 by 大隈 ,村山
 * @version  Rev 24.1.16  V2A9-1109 勤怠締画面に「違算人件費再計算」対象のデータがある旨を表示する改修（s-1364） by 森口
 * @version  Rev 24.1.23  V2A9-870 勤怠締プログラム強化（s-1270） by 森口
 */
class Tbf080Dao extends BaseKintaiDao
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
     * [M_勤怠基本]レコード取得処理。
     *
     * @param string $kigyoCode [M_勤怠基本].[企業CD]
     * @return bool 対象データ有の場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiBaseInfo(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
FROM M_勤怠基本 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠基本]レコード取得処理。
     *
     * @param string $fcmode   FCMode
     * @param string $baseDate 閉店基点日
     * @return bool 対象データ有の場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiBaseInfoForFc(string $fcmode, string $baseDate): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
FROM M_勤怠基本 WITH(NOLOCK)
SQL;
        $sql .= ' WHERE 企業CD IN';
        $sql .= ' (SELECT 企業CD FROM (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        $sql .= ' ) AS WK_FC企業)';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        return $stmt->selectExistData();
    }

    /**
     * [M_企業]レコード取得処理。
     * 企業データを取得する。
     *
     * @param string $fcmode           FCMode
     * @param string $baseDate         閉店基点日
     * @param string $kigyoCode        企業CD
     * @param string $fcOwnerKigyoCode FCｵｰﾅｰ企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoInfo(string $fcmode, string $baseDate, string $kigyoCode, string $fcOwnerKigyoCode): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  M_企業.企業CD AS コード';
        $sql .= ' ,M_企業.企業略称 AS 名称';
        $sql .= ' FROM M_企業 WITH(NOLOCK)';
        $sql .= ' INNER JOIN';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.企業CD';
        $sql .= '  ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  INNER JOIN (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $sql .= '  AND 企業CD = :kigyoCode_1';
        }
        $sql .= ' ) WK_企業';
        $sql .= ' ON M_店舗.企業CD = WK_企業.企業CD';
        $sql .= ' AND M_店舗.店舗CD = WK_企業.店舗CD) AS FC_店舗';
        if ($fcmode === FcMode::FC_SEE) {
            $sql .= ' ON M_企業.企業CD = FC_店舗.企業CD';
        } else {
            $sql .= ' ON M_企業.企業CD = FC_店舗.FCｵｰﾅｰ企業CD';
            if ($fcOwnerKigyoCode !== '0') {
                $sql .= ' WHERE M_企業.企業CD = :fcOwnerKigyoCode_1';
            }
        }
        $sql .= ' GROUP BY M_企業.企業CD, M_企業.企業略称';
        $sql .= ' ORDER BY M_企業.企業CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        }
        if ($fcmode !== FcMode::FC_SEE && $fcOwnerKigyoCode !== '0') {
            $stmt->bindIntValue('fcOwnerKigyoCode_1', $fcOwnerKigyoCode);
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_企業修正]レコード取得処理。
     * 勤怠確認区分を取得する。
     *
     * @param string $fcmode   FCMode
     * @param string $baseDate 閉店基点日
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiCheckKubun(string $fcmode, string $baseDate): int
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  SUM(勤怠確認区分)';
        $sql .= ' FROM (';
        $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, '0', '0');
        $sql .= ' ) AS WK_勤怠確認区分';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        try {
            $result = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            $result = 0;
        }
        return $result;
    }

    /**
     * [M_店舗]レコード取得処理。
     * 店舗の勤怠確認データを取得する。
     *
     * @param string $fcmode           FCMode
     * @param string $baseDate         閉店基点日
     * @param string $fcOwnerKigyoCode FCｵｰﾅｰ企業CD
     * @param string $shimeTani        締単位
     * @param string $kigyoCode        企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoKintaiCheckData(string $fcmode, string $baseDate, string $fcOwnerKigyoCode, string $shimeTani, string $kigyoCode): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  WK_勤怠確認区分.企業CD';
        $sql .= ' ,WK_勤怠確認区分.店舗CD';
        $sql .= ' ,M_店舗.店舗名称';
        $sql .= ' ,B_勤怠実績確認F.確認日時';
        $sql .= ' ,B_勤怠実績確認F.確認日時PA';
        $sql .= ' ,WK_勤怠確認区分.勤怠確認区分';
        $sql .= ' ,WK_勤怠確認区分.FCｵｰﾅｰ企業CD';
        $sql .= ' ,WK_勤怠確認区分.FC店舗設定';
        $sql .= ' ,WK_勤怠確認区分.設定対象企業CD';
        $sql .= ' ,B_勤怠実績確認F.月度';
        $sql .= ' ,B_勤怠実績確認F.月度PA';
        $sql .= ' ,CASE WHEN B_勤怠実績確認F.月度 + \'/01\' >= B_勤怠実績確認F.月度PA + \'/01\' THEN B_勤怠実績確認F.月度 ELSE B_勤怠実績確認F.月度PA END AS 月度_大';
        $sql .= ' FROM (';
        $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, $kigyoCode, $fcOwnerKigyoCode);
        $sql .= ' ) AS WK_勤怠確認区分';
        $sql .= ' LEFT JOIN B_勤怠実績確認F WITH(NOLOCK)';
        $sql .= ' ON WK_勤怠確認区分.企業CD = B_勤怠実績確認F.企業CD';
        $sql .= ' AND WK_勤怠確認区分.店舗CD = B_勤怠実績確認F.店舗CD';
        $sql .= ' LEFT JOIN M_店舗 WITH(NOLOCK)';
        $sql .= ' ON WK_勤怠確認区分.企業CD = M_店舗.企業CD';
        $sql .= ' AND WK_勤怠確認区分.店舗CD = M_店舗.店舗CD';
        if ($shimeTani === '1' && $fcOwnerKigyoCode === '0') {
            $sql .= ' WHERE WK_勤怠確認区分.FCｵｰﾅｰ企業CD = 0';
        }
        $sql .= ' ORDER BY WK_勤怠確認区分.企業CD, WK_勤怠確認区分.設定対象企業CD, WK_勤怠確認区分.店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        }
        if ($fcmode === FcMode::NORMAL && $fcOwnerKigyoCode !== '0') {
            $stmt->bindIntValue('fcOwnerKigyoCode_1', $fcOwnerKigyoCode);
        }
        return $stmt->selectArrayData();
    }

    /**
     * 企業設定単位の店舗情報を取得する。
     *
     * @param string $fcmode      FCMode
     * @param string $baseDate    閉店基点日
     * @param string $shimeTani   締単位
     * @param string $kigyoCode   企業CD
     * @param array  $criteria    検索条件
     *                            [
     *                            'kigyoCode' =>'選択企業CD',
     *                            ]
     * @param array  $wkTenpoCode 店舗CD(参照渡し)
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoSettingTenpoList(string $fcmode, string $baseDate, string $shimeTani, string $kigyoCode, array $criteria, array &$wkTenpoCode): string
    {
        $aspitSession = $this->getAspitSession();
        $temp = '';
        $idx = 0;

        //企業設定単位の店舗情報取得
        if ($kigyoCode === $aspitSession->workComCode()) {
            $sqlKigyoCode = '0';
        } else {
            $sqlKigyoCode = $kigyoCode;
        }

        if ($this->notEmpty($criteria['kigyoCode'])) {
            $crKigyoCode = $criteria['kigyoCode'];
        } else {
            $crKigyoCode = $criteria['hidKigyoCode'];
        }

        //SQL構築
        $sql = ' SELECT';
        $sql .= '  企業CD';
        $sql .= ' ,店舗CD';
        $sql .= ' ,設定対象企業CD';
        $sql .= ' ,FC店舗設定';
        $sql .= ' FROM (';
        switch ($shimeTani) {
            case '0':
                $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, '0', '0');
                break;
            case '1':
                $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, '0', $crKigyoCode);
                break;
            case '2':
                $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, $crKigyoCode, '0');
                break;
        }
        $sql .= ' ) AS WK_店舗ﾘｽﾄ';
        switch ($shimeTani) {
            case '1':
                //締単位が【直営】の場合、直営店舗のみ取得の条件絞込み
                if ($crKigyoCode === '0') {
                    $sql .= ' WHERE FCｵｰﾅｰ企業CD = :kigyoCode_2';
                }
                break;
            case '2':
                //【FCｼﾞｰ機能】企業選択なしの場合、対象企業の店舗取得
                if ($crKigyoCode === '0') {
                    $sql .= ' WHERE 企業CD = :kigyoCode_2';
                }
                break;
        }
        $sql .= ' ORDER BY 企業CD, 設定対象企業CD, 店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($fcmode === FcMode::NORMAL && $crKigyoCode !== '0' && $shimeTani === '1') {
            $stmt->bindIntValue('fcOwnerKigyoCode_1', $crKigyoCode);
        }
        if ($crKigyoCode !== '0' && $shimeTani === '2') {
            $stmt->bindIntValue('kigyoCode_1', $crKigyoCode);
        }
        switch ($shimeTani) {
            case '1':
            case '2':
                if ($crKigyoCode === '0') {
                    $stmt->bindIntValue('kigyoCode_2', $sqlKigyoCode);
                }
                break;
        }
        $array = $stmt->selectArrayData();

        $tenpoCode = '';
        $kigyoTaniFlg = '1';
        foreach ($array as $key => $row) {
            if ($temp !== $row['設定対象企業CD']) {
                //企業設定単位の先頭の店舗コードを取得する
                $wkTenpoCode[$idx] = $row['店舗CD'];
                $temp = $row['設定対象企業CD'];
                $idx += 1;
            }
            if ($shimeTani === '0') {
                //締単位【企業】の場合、画面表示企業単位が複数企業分になるかの判断
                if ($row['FC店舗設定'] === '1') {
                    $kigyoTaniFlg = '0';
                }
                if ($sqlKigyoCode === $row['設定対象企業CD']) {
                    if ($this->notEmpty($tenpoCode)) {
                        $tenpoCode .= ',';
                    }
                    $tenpoCode .= $row['店舗CD'];
                }
            } else {
                if ($key > 0) {
                    $tenpoCode .= ',';
                }
                $tenpoCode .= $row['店舗CD'];
            }
        }
        //表示企業単位が１つの場合、引継ぎ店舗CD=""とする
        if ($shimeTani === '0' && $kigyoTaniFlg === '1') {
            $tenpoCode = '';
        }

        return $tenpoCode;
    }

    /**
     * 締データ取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $shimeTani 締単位
     * @param array  $criteria  検索条件
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function getKintaiShimeData(string $kigyoCode, string $tenpoCode, string $shimeTani, array $criteria): array
    {
        $array = array();
        switch ($shimeTani) {
            case '0': //企業
            case '1': //直営/FC
                if ($shimeTani === '0' && !$this->notEmpty($tenpoCode)) {
                    //[B_勤怠実績締F]レコード取得処理(締単位【企業】で企業単位が１つの場合)
                    $this->logger->debug('Tbf080Dao->selectKintaiShimeData1：[B_勤怠実績締F]レコード取得処理(締単位【企業】で企業単位が１つの場合)');
                    $array = $this->selectKintaiShimeData1($kigyoCode);
                } else {
                    //[B_勤怠実績締F]レコード取得処理(締単位が企業で企業単位が複数ある場合)
                    $this->logger->debug('Tbf080Dao->selectKintaiShimeData2：[B_勤怠実績締F]レコード取得処理(締単位が企業で企業単位が複数ある場合)');
                    $array = $this->selectKintaiShimeData2($kigyoCode, $tenpoCode, $shimeTani, $criteria);
                }
                break;
            case '2': //FCｼﾞｰ
                //[B_勤怠実績締F]レコード取得処理(FCｼﾞｰの場合)
                $this->logger->debug('Tbf080Dao->selectKintaiShimeData3：[B_勤怠実績締F]レコード取得処理(FCｼﾞｰの場合)');
                $array = $this->selectKintaiShimeData3($kigyoCode, $tenpoCode);
                break;
        }
        return $array;
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * 締単位【企業】で企業単位が１つの場合（店舗CD=0）
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    private function selectKintaiShimeData1(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
B_勤怠実績締F.締年月度
,B_勤怠実績締F.締年月度PA
,B_勤怠実績締F.処理中ﾌﾗｸﾞ
,B_勤怠実績締F.処理中ﾌﾗｸﾞPA
,CASE WHEN B_勤怠実績締F.結果CD = 0 THEN 0 ELSE (CASE WHEN B_勤怠実績締結果F2024.従業員区分 = 0 THEN B_勤怠実績締結果F2024.結果CD ELSE 0 END) END AS 結果CD
,CASE WHEN B_勤怠実績締F.結果CD_PA = 0 THEN 0 ELSE (CASE WHEN B_勤怠実績締結果F2024.従業員区分 > 0 THEN B_勤怠実績締結果F2024.結果CD ELSE 0 END) END AS 結果CD_PA
FROM B_勤怠実績締F WITH(NOLOCK)
LEFT JOIN B_勤怠実績締結果F2024 WITH(NOLOCK)
ON B_勤怠実績締F.企業CD = B_勤怠実績締結果F2024.企業CD
WHERE B_勤怠実績締F.企業CD = :kigyoCode_1
AND B_勤怠実績締F.店舗CD = 0
AND B_勤怠実績締結果F2024.FCｵｰﾅｰ企業CD = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        return $stmt->selectArrayData();
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * 締単位が企業で企業単位が複数ある場合
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $shimeTani 締単位
     * @param array  $criteria  検索条件
     *                          [
     *                          'kigyoCode' =>'選択企業CD',
     *                          ]
     * @return array
     * @throws AspitException DBエラー発生時
     * @noinspection DuplicatedCode 重複行がたくさん出るのを何とかしたいが、それ以外の問題が大きいので目をつぶる
     */
    private function selectKintaiShimeData2(string $kigyoCode, string $tenpoCode, string $shimeTani, array $criteria): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  MIN(締年月度) AS 締年月度';
        $sql .= ' ,MIN(締年月度PA) AS 締年月度PA';
        $sql .= ' ,WK_最終締.処理中ﾌﾗｸﾞ';
        $sql .= ' ,WK_最終締.処理中ﾌﾗｸﾞPA';
        $sql .= ' ,WK_最終締.結果CD';
        $sql .= ' ,WK_最終締.結果CD_PA';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.企業CD';
        $sql .= '  ,M_店舗.店舗CD';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.締年月度, \'\') >= ISNULL(WK_企業締.締年月度, \'\') THEN ISNULL(B_勤怠実績締F.締年月度, \'\') ELSE ISNULL(WK_企業締.締年月度, \'\') END AS 締年月度';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.締年月度PA, \'\') >= ISNULL(WK_企業締.締年月度PA, \'\') THEN ISNULL(B_勤怠実績締F.締年月度PA, \'\') ELSE ISNULL(WK_企業締.締年月度PA, \'\') END AS 締年月度PA';
        $sql .= '  ,ISNULL(B_勤怠実績締F.処理中ﾌﾗｸﾞ, 0) AS 処理中ﾌﾗｸﾞ';
        $sql .= '  ,ISNULL(B_勤怠実績締F.処理中ﾌﾗｸﾞPA, 0) AS 処理中ﾌﾗｸﾞPA';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.結果CD, 0) = 0 THEN 0 ELSE (CASE WHEN B_勤怠実績締結果F2024.従業員区分 = 0 THEN B_勤怠実績締結果F2024.結果CD ELSE 0 END) END AS 結果CD';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.結果CD_PA, 0) = 0 THEN 0 ELSE (CASE WHEN B_勤怠実績締結果F2024.従業員区分 > 0 THEN B_勤怠実績締結果F2024.結果CD ELSE 0 END) END AS 結果CD_PA';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  LEFT JOIN B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  ON M_店舗.企業CD = B_勤怠実績締F.企業CD';
        $sql .= '  AND M_店舗.店舗CD = B_勤怠実績締F.店舗CD';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT *';
        $sql .= '   FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_1';
        $sql .= '   AND 店舗CD = 0) AS WK_企業締';
        $sql .= '  ON M_店舗.企業CD = WK_企業締.企業CD';
        $sql .= '  LEFT JOIN B_勤怠実績締結果F2024 WITH(NOLOCK)';
        $sql .= '  ON B_勤怠実績締F.企業CD = B_勤怠実績締結果F2024.企業CD';
        $sql .= '  AND M_店舗.FCｵｰﾅｰ企業CD = B_勤怠実績締結果F2024.FCｵｰﾅｰ企業CD';
        $sql .= '  WHERE M_店舗.企業CD = :kigyoCode_2';
        if ($shimeTani === '1') {
            $sql .= '  AND M_店舗.FCｵｰﾅｰ企業CD IN (:kigyoCode_3)';
        }
        $sql .= '  AND M_店舗.店舗CD IN (0,';
        $sql .= $tenpoCode;
        $sql .= '  )';
        $sql .= ' ) AS WK_最終締';
        $sql .= ' GROUP BY WK_最終締.処理中ﾌﾗｸﾞ, WK_最終締.処理中ﾌﾗｸﾞPA, WK_最終締.結果CD, WK_最終締.結果CD_PA';
        $sql .= ' ORDER BY WK_最終締.処理中ﾌﾗｸﾞ DESC, WK_最終締.処理中ﾌﾗｸﾞPA DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        if ($shimeTani === '1') {
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        }
        return $stmt->selectArrayData();
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * FCｼﾞｰの場合
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitException DBエラー発生時
     * @noinspection DuplicatedCode 重複行がたくさん出るのを何とかしたいが、それ以外の問題が大きいので目をつぶる
     */
    private function selectKintaiShimeData3(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  MIN(締年月度) AS 締年月度';
        $sql .= ' ,MIN(締年月度PA) AS 締年月度PA';
        $sql .= ' ,WK_最終締.処理中ﾌﾗｸﾞ';
        $sql .= ' ,WK_最終締.処理中ﾌﾗｸﾞPA';
        $sql .= ' ,WK_最終締.結果CD';
        $sql .= ' ,WK_最終締.結果CD_PA';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.企業CD';
        $sql .= '  ,M_店舗.店舗CD';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.締年月度, \'\') >= ISNULL(WK_企業締.締年月度, \'\') THEN ISNULL(B_勤怠実績締F.締年月度, \'\') ELSE ISNULL(WK_企業締.締年月度, \'\') END AS 締年月度';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.締年月度PA, \'\') >= ISNULL(WK_企業締.締年月度PA, \'\') THEN ISNULL(B_勤怠実績締F.締年月度PA, \'\') ELSE ISNULL(WK_企業締.締年月度PA, \'\') END AS 締年月度PA';
        $sql .= '  ,ISNULL(B_勤怠実績締F.処理中ﾌﾗｸﾞ, 0) AS 処理中ﾌﾗｸﾞ';
        $sql .= '  ,ISNULL(B_勤怠実績締F.処理中ﾌﾗｸﾞPA, 0) AS 処理中ﾌﾗｸﾞPA';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.結果CD, 0) = 0 THEN 0 ELSE (CASE WHEN B_勤怠実績締結果F2024.従業員区分 = 0 THEN B_勤怠実績締結果F2024.結果CD ELSE 0 END) END AS 結果CD';
        $sql .= '  ,CASE WHEN ISNULL(B_勤怠実績締F.結果CD_PA, 0) = 0 THEN 0 ELSE (CASE WHEN B_勤怠実績締結果F2024.従業員区分 > 0 THEN B_勤怠実績締結果F2024.結果CD ELSE 0 END) END AS 結果CD_PA';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  LEFT JOIN B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  ON M_店舗.企業CD = B_勤怠実績締F.企業CD';
        $sql .= '  AND M_店舗.店舗CD = B_勤怠実績締F.店舗CD';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT *';
        $sql .= '   FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_1';
        $sql .= '   AND 店舗CD = 0) AS WK_企業締';
        $sql .= '  ON M_店舗.企業CD = WK_企業締.企業CD';
        $sql .= '  LEFT JOIN B_勤怠実績締結果F2024 WITH(NOLOCK)';
        $sql .= '  ON B_勤怠実績締F.企業CD = B_勤怠実績締結果F2024.企業CD';
        $sql .= '  AND M_店舗.FCｵｰﾅｰ企業CD = B_勤怠実績締結果F2024.FCｵｰﾅｰ企業CD';
        $sql .= '  WHERE M_店舗.企業CD = :kigyoCode_2';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  AND M_店舗.店舗CD IN (';
            $sql .= $tenpoCode;
            $sql .= '  )';
        }
        $sql .= ' ) AS WK_最終締';
        $sql .= ' GROUP BY WK_最終締.処理中ﾌﾗｸﾞ, WK_最終締.処理中ﾌﾗｸﾞPA, WK_最終締.結果CD, WK_最終締.結果CD_PA';
        $sql .= ' ORDER BY WK_最終締.処理中ﾌﾗｸﾞ DESC, WK_最終締.処理中ﾌﾗｸﾞPA DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        return $stmt->selectArrayData();
    }


    /**
     * [B_勤怠締月度別社員復元日付F]データ取得。
     * 締解除時に登録された復元日付を取得する。
     *
     * @return string
     * @param string $kigyoCode 企業CD
     * @param string $shimeNenGetsudo 締年月度
     * @param int $employeeKubun 0:社員 1:PA
     * @param array $tenpoCodeList 対象店舗CDリスト
     * @throws AspitNoRecordException レコードなし時。null時。
     */
    public function selectRestorationDate(string $kigyoCode, string $shimeNenGetsudo, int $employeeKubun, array $tenpoCodeList): string
    {
        //SQL構築
        $sql = ' SELECT MAX(復元日付) AS 復元日付';
        $sql .= ' FROM B_勤怠締月度別社員復元日付F WITH(NOLOCK)';
        $sql .= ' WHERE B_勤怠締月度別社員復元日付F.企業CD = :kigyoCode ';
        $sql .= ' AND B_勤怠締月度別社員復元日付F.締年月度 = :shimeNenGetsudo ';
        $sql .= ' AND B_勤怠締月度別社員復元日付F.従業員区分 = :employeeKubun ';
        $sql .= ' AND B_勤怠締月度別社員復元日付F.店舗CD IN ( ';
        for ($i = 0; $i < count($tenpoCodeList); $i++) {
            $sql .= ' :tenpoCode_' . $i . ',';
        }
        $sql = substr($sql, 0, -1);
        $sql .= ')';
        $sql .= ' GROUP BY B_勤怠締月度別社員復元日付F.復元日付';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('shimeNenGetsudo', $shimeNenGetsudo);
        $stmt->bindIntValue('employeeKubun', $employeeKubun);
        for ($i = 0; $i < count($tenpoCodeList); $i++) {
            $stmt->bindStrValue('tenpoCode_' .$i, $tenpoCodeList[$i]);
        }
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [M_社員]レコード取得処理。
     * 指定店舗内で、締期間内に研修者がいるかどうかを判定する。
     *
     * @param string $fcmode        FCMode
     * @param string $baseDate      閉店基点日
     * @param string $shimeTani     締単位
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $employeeKubun 社員区分(0:社員、1:PA)
     * @param array  $criteria      検索条件
     *                              [
     *                              'kigyoCode'     =>'選択企業CD',
     *                              'shimeDateFrom' =>'締日_From',
     *                              'shimeDateTo'   =>'締日_To',
     *                              ]
     * @return string 0:研修者なし、1:研修者あり
     * @throws AspitException DBエラー発生時
     */
    public function selectTrainingEmployeeData(string $fcmode, string $baseDate, string $shimeTani, string $kigyoCode, string $tenpoCode, string $employeeKubun, array $criteria): string
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  COUNT(*) AS 件数';
        $sql .= ' ,CASE WHEN COUNT(社員研修期間) > 0 OR COUNT(ﾊﾟｰﾄ研修期間) > 0 OR COUNT(ｱﾙﾊﾞｲﾄ研修期間) > 0 THEN 1 ELSE 0 END AS 基本M存在ﾌﾗｸﾞ';
        $sql .= ' FROM M_社員 WITH(NOLOCK)';
        $sql .= ' LEFT JOIN (';
        switch ($shimeTani) {
            case '0':
                $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, '0', '0');
                break;
            case '1':
                $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, '0', $criteria['kigyoCode']);
                break;
            case '2':
                $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, $criteria['kigyoCode'], '0');
                break;
        }
        $sql .= ' ) AS WK_店舗別FCｵｰﾅｰﾘｽﾄ';
        $sql .= ' ON M_社員.企業CD = WK_店舗別FCｵｰﾅｰﾘｽﾄ.企業CD';
        $sql .= ' AND M_社員.店舗CD = WK_店舗別FCｵｰﾅｰﾘｽﾄ.店舗CD';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON TMP_店舗別勤怠基本.企業CD = WK_店舗別FCｵｰﾅｰﾘｽﾄ.企業CD';
        $sql .= ' AND TMP_店舗別勤怠基本.店舗CD = WK_店舗別FCｵｰﾅｰﾘｽﾄ.店舗CD';
        $sql .= ' WHERE 退社年月日 >= :nengappiF_1';
        $sql .= ' AND 入社年月日 <= :nengappiT_1';
        $sql .= ' AND 研修者区分 = 1';
        switch ($employeeKubun) {
            case '0':
                $sql .= ' AND M_社員.社員区分 = 0';
                break;
            case '1':
                $sql .= ' AND M_社員.社員区分 <> 0';
                break;
        }
        $sql .= ' AND M_社員.企業CD = :kigyoCode_2';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= ' AND M_社員.店舗CD IN (';
            $sql .= $tenpoCode;
            $sql .= ' )';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        switch ($shimeTani) {
            case '1':
                if ($fcmode === FcMode::NORMAL && $criteria['kigyoCode'] !== '0') {
                    $stmt->bindIntValue('fcOwnerKigyoCode_1', $criteria['kigyoCode']);
                }
                break;
            case '2':
                if ($criteria['kigyoCode'] !== '0') {
                    $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
                }
                break;
        }
        $stmt->bindStrValue('nengappiF_1', $criteria['shimeDateFrom']);
        $stmt->bindStrValue('nengappiT_1', $criteria['shimeDateTo']);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $array = $stmt->selectFirstRow();

        //研修者の有無判定
        if ((int)$array['件数'] > 0 && $array['基本M存在ﾌﾗｸﾞ'] === '1') {
            return '1';
        } else {
            return '0';
        }
    }

    /**
     * 未承認の有無判定処理。
     *
     * @param string $fcmode    FCMode
     * @param string $baseDate  閉店基点日
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param bool   $isPa      PAかどうか
     * @param array  $criteria  検索条件['kigyoCode' =>'選択企業CD', 'shimeDateFrom' =>'締日_From', 'shimeDateTo' =>'締日_To']
     * @return bool
     * @throws AspitDatabaseException
     */
    public function selectExistNotApproved(string $fcmode, string $baseDate, string $kigyoCode, string $tenpoCode, bool $isPa, array $criteria): bool
    {
        if ($this->notEmpty($tenpoCode)) {
            $tenpoList = explode(',', $tenpoCode);
        } else {
            $tenpoList = [];
        }
        $parameterInfoList = new ParameterInfoList();

        $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績申請F] WITH(NOLOCK)
 INNER JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [M_社員].[社員CD] = [B_勤怠実績申請F].[社員CD]
 WHERE [B_勤怠実績申請F].[年月日] BETWEEN :dateFrom AND :dateTo
 AND [B_勤怠実績申請F].[承認ステータス] = 0

SQL;
        $parameterInfoList->addStrValue('dateFrom', $criteria['shimeDateFrom']);
        $parameterInfoList->addStrValue('dateTo', $criteria['shimeDateTo']);

        $sql .= ' AND EXISTS (SELECT * FROM (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql .= ') AS 対象店舗';
        $sql .= ' WHERE 対象店舗.[企業CD] = [M_社員].[企業CD]';
        $sql .= ' AND 対象店舗.[店舗CD] = [M_社員].[店舗CD]';
        $sql .= ')';
        if ($isPa) {
            $sql .= ' AND [M_社員].[社員区分] IN (1, 2)';
        } else {
            $sql .= ' AND [M_社員].[社員区分] = 0';
        }
        $sql .= ' AND [M_社員].[企業CD] = :kigyoCode';
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        if ($tenpoList) {
            $sqlPartsList = [];
            for ($idx = 0; $idx < count($tenpoList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $sqlPartsList[] = ":tenpoCode_$suffix";
                $parameterInfoList->addIntValue("tenpoCode_$suffix", $tenpoList[$idx]);
            }
            $sql .= ' AND [M_社員].[店舗CD] IN (' . implode(', ', $sqlPartsList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, 'prefix');

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 違算人件費/再計算対象の有無判定処理。
     *
     * @param string $fcmode    FCMode
     * @param string $baseDate  閉店基点日
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param bool   $isPa      PAかどうか
     * @param array  $criteria  検索条件['targetYm' =>'指定月度', 'getsudoFrom' =>'対象月度_From', 'getsudoTo' =>'対象月度_To']
     * @return bool true:存在する、false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistIsanPersonalCost(string $fcmode, string $baseDate, string $kigyoCode, string $tenpoCode, bool $isPa, array $criteria): bool
    {
        if ($criteria['targetYm'] < $criteria['getsudoFrom'] || $criteria['getsudoTo'] < $criteria['targetYm'] || $criteria['getsudoTo'] < $criteria['getsudoFrom']) {
            return false;
        }
        if ($this->notEmpty($tenpoCode)) {
            $tenpoList = explode(',', $tenpoCode);
        } else {
            $tenpoList = [];
        }

        $parameterInfoList = new ParameterInfoList();

        $sql = <<<'SQL'
SELECT *
  FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
 INNER JOIN [M_社員] WITH(NOLOCK)
         ON [M_社員].[企業CD] = [B_勤怠実績再計算対象].[企業CD]
        AND [M_社員].[社員CD] = [B_勤怠実績再計算対象].[社員CD]
 WHERE [B_勤怠実績再計算対象].[企業CD] = :kigyoCode
   AND [B_勤怠実績再計算対象].[対象月度] = :targetYm
   AND [B_勤怠実績再計算対象].[再計算対象区分] = 1
SQL;

        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addStrValue('targetYm', $criteria['targetYm']);

        $sql .= ' AND EXISTS (SELECT * FROM (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, 'prefix');
        $sql .= ') AS 対象店舗';
        $sql .= ' WHERE 対象店舗.[企業CD] = [M_社員].[企業CD]';
        $sql .= ' AND 対象店舗.[店舗CD] = [M_社員].[店舗CD]';
        $sql .= ')';
        if ($isPa) {
            $sql .= ' AND [M_社員].[社員区分] IN (1, 2)';
        } else {
            $sql .= ' AND [M_社員].[社員区分] = 0';
        }
        if ($tenpoList) {
            $sqlPartsList = [];
            for ($idx = 0; $idx < count($tenpoList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $sqlPartsList[] = ":tenpoCode_$suffix";
                $parameterInfoList->addIntValue("tenpoCode_$suffix", $tenpoList[$idx]);
            }
            $sql .= ' AND [M_社員].[店舗CD] IN (' . implode(', ', $sqlPartsList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, 'prefix');

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [B_勤怠実績F]レコード取得処理。
     * 勤怠・応援データを取得する。
     *
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $employeeKubun 社員区分(0:社員、1:PA)
     * @return string 最古の年月日
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultData(string $kigyoCode, string $tenpoCode, string $employeeKubun): string
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  MIN(年月日) AS 年月日';
        $sql .= ' FROM';
        $sql .= ' (SELECT 年月日';
        $sql .= '  FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '  INNER JOIN M_社員 WITH(NOLOCK)';
        $sql .= '  ON B_勤怠実績F.企業CD = M_社員.企業CD';
        $sql .= '  AND B_勤怠実績F.社員CD = M_社員.社員CD';
        $sql .= '  WHERE B_勤怠実績F.企業CD = :kigyoCode_1';
        switch ($employeeKubun) {
            case '0':
                $sql .= ' AND M_社員.社員区分 = 0';
                break;
            case '1':
                $sql .= ' AND M_社員.社員区分 <> 0';
                break;
        }
        if ($this->notEmpty($tenpoCode)) {
            $sql .= ' AND B_勤怠実績F.店舗CD IN (';
            $sql .= $tenpoCode;
            $sql .= ' )';
        }
        $sql .= '  UNION';
        $sql .= '  SELECT 年月日';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  INNER JOIN M_社員 WITH(NOLOCK)';
        $sql .= '  ON B_応援実績F.企業CD = M_社員.企業CD';
        $sql .= '  AND B_応援実績F.社員CD = M_社員.社員CD';
        $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_2';
        switch ($employeeKubun) {
            case '0':
                $sql .= '  AND M_社員.社員区分 = 0';
                break;
            case '1':
                $sql .= '  AND M_社員.社員区分 <> 0';
                break;
        }
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  AND B_応援実績F.店舗CD IN (';
            $sql .= $tenpoCode;
            $sql .= '  )';
        }
        $sql .= ' ) AS データ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        try {
            $result = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $result = '';
        }
        return $result;
    }

    /**
     * 勤怠確認区分の取得SQL作成処理。
     *
     * @param string $fcmode           FCMode
     * @param string $baseDate         閉店基点日
     * @param string $kigyoCode        企業CD
     * @param string $fcOwnerKigyoCode FCｵｰﾅｰ企業CD
     * @return string
     */
    private function getKintaiCheckKubunSql(string $fcmode, string $baseDate, string $kigyoCode, string $fcOwnerKigyoCode): string
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  WK_店舗.企業CD';
        $sql .= ' ,WK_店舗.FCｵｰﾅｰ企業CD';
        $sql .= ' ,WK_店舗.店舗CD';
        if ($fcmode === FcMode::FC_SEE) {
            $sql .= ' ,CASE WHEN WK_FC企業修正.FC店舗設定 = 1 THEN WK_FC企業修正.勤怠確認区分 ELSE ISNULL(M_企業修正.勤怠確認区分, WK_FC企業修正.勤怠確認区分) END AS 勤怠確認区分';
        } else {
            $sql .= ' ,CASE WHEN WK_店舗.FCｵｰﾅｰ企業CD = 0 THEN M_企業修正.勤怠確認区分 ELSE';
            $sql .= '   CASE WHEN WK_FC企業修正.FC店舗設定 = 1 THEN WK_FC企業修正.勤怠確認区分 ELSE M_企業修正.勤怠確認区分 END';
            $sql .= '  END AS 勤怠確認区分';
        }
        $sql .= ' ,ISNULL(WK_FC企業修正.FC店舗設定, 0) AS FC店舗設定';
        $sql .= ' ,CASE WHEN ISNULL(WK_FC企業修正.FC店舗設定, 0) = 0 THEN 0 ELSE WK_店舗.FCｵｰﾅｰ企業CD END AS 設定対象企業CD';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.*';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  INNER JOIN (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $sql .= '  AND 企業CD = :kigyoCode_1';
        }
        $sql .= '  ) AS WK_企業';
        $sql .= '  ON M_店舗.企業CD = WK_企業.企業CD';
        $sql .= '  AND M_店舗.店舗CD = WK_企業.店舗CD) AS WK_店舗';
        $sql .= ' LEFT JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= ' ON WK_店舗.企業CD = M_企業修正.企業CD';
        $sql .= ' LEFT JOIN M_企業修正 AS WK_FC企業修正 WITH(NOLOCK)';
        $sql .= ' ON WK_店舗.FCｵｰﾅｰ企業CD = WK_FC企業修正.企業CD';
        if ($fcmode === FcMode::NORMAL && $fcOwnerKigyoCode !== '0') {
            $sql .= ' WHERE WK_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode_1';
        }
        return $sql;
    }

    /**
     * [B_勤怠実績確認F]更新処理。
     *
     * @param string $kigyoCode      [B_勤怠実績確認F].[企業CD]
     * @param string $tenpoCode      [B_勤怠実績確認F].[店舗CD]
     * @param string $getsudo        [B_勤怠実績確認F].[月度(PA)]
     * @param string $cancelDateTime [B_勤怠実績確認F].[解除日時(PA)]
     * @param string $checkKubun     確認区分(0:従業員・店舗、1:社員、2:PA)
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateKintaiResultCheck(string $kigyoCode, string $tenpoCode, string $getsudo, string $cancelDateTime, string $checkKubun): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $where = '';
        $sql .= ' UPDATE B_勤怠実績確認F SET';
        switch ($checkKubun) {
            case '0': //従業員・店舗
                $sql .= '   月度 = (CASE WHEN isDate(月度) = 0 THEN LEFT(CONVERT(varchar, DATEADD(month, -1, 月度 + \'/01\'), 111), 7) ELSE \'\' END)';
                $sql .= '  ,月度PA = (CASE WHEN isDate(月度PA) = 0 THEN LEFT(CONVERT(varchar, DATEADD(month, -1, 月度PA + \'/01\'), 111), 7) ELSE \'\' END)';
                $sql .= '  ,確認日時 = \'9999/99/99 99:99:99\'';
                $sql .= '  ,確認ﾕｰｻﾞID = \'\'';
                $sql .= '  ,確認日時PA = \'9999/99/99 99:99:99\'';
                $sql .= '  ,確認ﾕｰｻﾞIDPA = \'\'';
                $sql .= '  ,解除日時 = :cancelDateTime_1';
                $sql .= '  ,解除ﾕｰｻﾞID = :userId_1';
                $sql .= '  ,解除日時PA = :cancelDateTime_2';
                $sql .= '  ,解除ﾕｰｻﾞIDPA = :userId_2';
                break;
            case '1': //社員
                $sql .= '   月度 = (CASE WHEN isDate(月度) = 0 THEN LEFT(CONVERT(varchar, DATEADD(month, -1, 月度 + \'/01\'), 111), 7) ELSE \'\' END)';
                $sql .= '  ,確認日時 = \'9999/99/99 99:99:99\'';
                $sql .= '  ,確認ﾕｰｻﾞID = \'\'';
                $sql .= '  ,解除日時 = :cancelDateTime_1';
                $sql .= '  ,解除ﾕｰｻﾞID = :userId_1';
                $where = ' AND 月度 = :getsudo_1';
                break;
            case '2': //PA
                $sql .= '   月度PA = (CASE WHEN isDate(月度PA) = 0 THEN LEFT(CONVERT(varchar, DATEADD(month, -1, 月度PA + \'/01\'), 111), 7) ELSE \'\' END)';
                $sql .= '  ,確認日時PA = \'9999/99/99 99:99:99\'';
                $sql .= '  ,確認ﾕｰｻﾞIDPA = \'\'';
                $sql .= '  ,解除日時PA = :cancelDateTime_1';
                $sql .= '  ,解除ﾕｰｻﾞIDPA = :userId_1';
                $where = ' AND 月度PA = :getsudo_1';
                break;
        }
        $sql .= ' WHERE 企業CD = :kigyoCode_1';
        $sql .= ' AND 店舗CD = :tenpoCode_1';
        $sql .= $where;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        switch ($checkKubun) {
            case '0': //従業員・店舗
                $stmt->bindStrValue('cancelDateTime_1', $cancelDateTime);
                $stmt->bindStrValue('cancelDateTime_2', $cancelDateTime);
                $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
                $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
                break;
            case '1': //社員
            case '2': //PA
                $stmt->bindStrValue('cancelDateTime_1', $cancelDateTime);
                $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
                $stmt->bindStrValue('getsudo_1', $getsudo);
                break;
        }

        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績F]レコード取得処理。
     * 社員・PAの再計算対象の有無を取得する。
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $getsudoF   月度開始日
     * @param string $getsudoT   月度終了日
     * @param string $getsudoPaF 月度開始日PA
     * @param string $getsudoPaT 月度終了日PA
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultDataForReCalculationFlg(string $kigyoCode, string $tenpoCode, string $getsudoF, string $getsudoT, string $getsudoPaF, string $getsudoPaT): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  (SELECT';
        $sql .= '   CASE WHEN ISNULL(SUM(再計算対象ﾌﾗｸﾞ), 0) > 0 THEN 1 ELSE 0 END';
        $sql .= '   FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_1';
        $sql .= '   AND 店舗CD IN (';
        $sql .= $tenpoCode;
        $sql .= '   )';
        $sql .= '   AND 社員区分 = 0';
        $sql .= '   AND 年月日 >= :getsudoF_1';
        $sql .= '   AND 年月日 <= :getsudoT_1) AS 再計算対象ﾌﾗｸﾞ_社員';
        $sql .= ' ,(SELECT';
        $sql .= '   CASE WHEN ISNULL(SUM(再計算対象ﾌﾗｸﾞ), 0) > 0 THEN 1 ELSE 0 END';
        $sql .= '   FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_2';
        $sql .= '   AND 店舗CD IN (';
        $sql .= $tenpoCode;
        $sql .= '   )';
        $sql .= '   AND 社員区分 <> 0';
        $sql .= '   AND 年月日 >= :getsudoPaF_1';
        $sql .= '   AND 年月日 <= :getsudoPaT_1) AS 再計算対象ﾌﾗｸﾞ_PA';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('getsudoF_1', $getsudoF);
        $stmt->bindStrValue('getsudoT_1', $getsudoT);
        $stmt->bindStrValue('getsudoPaF_1', $getsudoPaF);
        $stmt->bindStrValue('getsudoPaT_1', $getsudoPaT);

        return $stmt->selectFirstRow();
    }

    /**
     * [M_店舗]レコード取得処理。
     * マスタ取得企業データを取得する。
     *
     * @param string $fcmode           FCMode
     * @param string $baseDate         閉店基点日
     * @param string $kigyoCode        企業CD
     * @param string $fcOwnerKigyoCode FCｵｰﾅｰ企業CD
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectMasterKigyoInfo(string $fcmode, string $baseDate, string $kigyoCode, string $fcOwnerKigyoCode): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= '  企業CD';
        $sql .= ' ,FC店舗設定';
        $sql .= ' ,設定対象企業CD';
        $sql .= ' FROM (';
        $sql .= $this->getKintaiCheckKubunSql($fcmode, $baseDate, $kigyoCode, $fcOwnerKigyoCode);
        $sql .= ' ) AS WK_ﾏｽﾀ取得企業';
        $sql .= ' GROUP BY 企業CD, FC店舗設定, 設定対象企業CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        }
        if ($fcmode === FcMode::NORMAL && $fcOwnerKigyoCode !== '0') {
            $stmt->bindIntValue('fcOwnerKigyoCode_1', $fcOwnerKigyoCode);
        }
        return $stmt->selectFirstRow();
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * データ存在チェックを行う。
     *
     * @param string $kigyoCode 企業CD
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultShimeForExistCheck(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
FROM B_勤怠実績締F WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 店舗CD = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * [B_勤怠実績締F]更新処理。
     * 締単位【企業】で企業単位が１つの場合（店舗CD=0）に実行。
     *
     * @param string $employeeKbn 社員区分(0:社員、1:PA)
     * @param string $kigyoCode   企業CD
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateKintaiResultShimeForSingle(string $employeeKbn, string $kigyoCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
UPDATE B_勤怠実績締F SET
 処理中ﾌﾗｸﾞ = (CASE WHEN :employeeKbn_1 = 1 THEN 処理中ﾌﾗｸﾞ ELSE 1 END)
,処理中ﾌﾗｸﾞPA = (CASE WHEN :employeeKbn_2 = 0 THEN 処理中ﾌﾗｸﾞPA ELSE 1 END)
,ﾕｰｻﾞID = :userId_1
,更新日付 = :updateDate_1
WHERE 企業CD = :kigyoCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('employeeKbn_1', $employeeKbn);
        $stmt->bindIntValue('employeeKbn_2', $employeeKbn);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate_1', date_create()->format('Y/m/d H:i:s'));
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);

        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績締F]登録処理。
     * 締単位【企業】で企業単位が１つの場合（店舗CD=0）に実行。
     *
     * @param string $employeeKbn 社員区分(0:社員、1:PA)
     * @param string $kigyoCode   企業CD
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertKintaiResultShimeForSingle(string $employeeKbn, string $kigyoCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_勤怠実績締F
(企業CD
,店舗CD
,締年月度
,締年月度PA
,処理中ﾌﾗｸﾞ
,処理中ﾌﾗｸﾞPA
,結果CD
,結果CD_PA
,ﾕｰｻﾞID
,更新日付
)
VALUES
(:kigyoCode_1
,0
,''
,''
,(CASE WHEN :employeeKbn_1 = 1 THEN 0 ELSE 1 END)
,(CASE WHEN :employeeKbn_2 = 0 THEN 0 ELSE 1 END)
,0
,0
,:userId_1
,:updateDate_1
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('employeeKbn_1', $employeeKbn);
        $stmt->bindIntValue('employeeKbn_2', $employeeKbn);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate_1', date_create()->format('Y/m/d H:i:s'));
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績締F]登録処理。
     * 締単位が企業で企業単位が複数ある場合、店舗分のﾃﾞｰﾀを作成。
     *
     * @param string $fcmode     FCMode
     * @param string $baseDate   閉店基点日
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param array  $criteria   検索条件
     *                           [
     *                           '$shoriKbn' =>'処理区分',
     *                           'kigyoCode' =>'選択企業CD',
     *                           ]
     * @return int
     * @throws AspitException DBエラー発生時
     * @noinspection DuplicatedCode 重複行がたくさん出るのを何とかしたいが、それ以外の問題が大きいので目をつぶる
     */
    public function insertKintaiResultShimeForMulti(string $fcmode, string $baseDate, string $kigyoCode, string $tenpoCode, array $criteria): int
    {
        $ctrl = new Tbf080Controller();
        //SQL構築
        $sql = ' INSERT INTO';
        $sql .= ' B_勤怠実績締F';
        $sql .= ' (企業CD';
        $sql .= ' ,店舗CD';
        $sql .= ' )';
        $sql .= ' SELECT';
        $sql .= '  M_店舗.企業CD';
        $sql .= ' ,M_店舗.店舗CD';
        $sql .= ' FROM M_店舗 WITH(NOLOCK)';
        $sql .= ' INNER JOIN (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $sql .= ' AND 企業CD = :kigyoCode_1';
        }
        $sql .= ' ) AS WK_店舗';
        $sql .= ' ON M_店舗.企業CD = WK_店舗.企業CD';
        $sql .= ' AND M_店舗.店舗CD = WK_店舗.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT *';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_2) AS B_勤怠実績締';
        $sql .= ' ON M_店舗.企業CD = B_勤怠実績締.企業CD';
        $sql .= ' AND M_店舗.店舗CD = B_勤怠実績締.店舗CD';
        $sql .= ' WHERE M_店舗.企業CD = :kigyoCode_3';
        if ($criteria['hidShoriKbn'] === $ctrl::SHORI_SHIME) {
            if ($criteria['hidKigyoCode'] !== '0') {
                $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_4';
            }
            if ($this->notEmpty($tenpoCode)) {
                $sql .= ' AND M_店舗.店舗CD IN (';
                $sql .= $tenpoCode;
                $sql .= ' )';
            }
        }
        $sql .= ' AND B_勤怠実績締.企業CD IS NULL';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        }
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        if ($criteria['hidShoriKbn'] === $ctrl::SHORI_SHIME) {
            if ($criteria['hidKigyoCode'] !== '0') {
                $stmt->bindIntValue('kigyoCode_4', $criteria['hidKigyoCode']);
            }
        }

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績締F]更新処理。
     * 締単位が企業で企業単位が複数ある場合、店舗分のﾃﾞｰﾀを作成。
     *
     * @param string $fcmode      FCMode
     * @param string $baseDate    閉店基点日
     * @param string $employeeKbn 社員区分(0:社員、1:PA)
     * @param string $kigyoCode   企業CD
     * @param string $tenpoCode   店舗CD
     * @param array  $criteria    検索条件
     *                            [
     *                            '$shoriKbn' =>'処理区分',
     *                            'kigyoCode' =>'選択企業CD',
     *                            ]
     * @return int
     * @throws AspitException DBエラー発生時
     * @noinspection DuplicatedCode 重複行がたくさん出るのを何とかしたいが、それ以外の問題が大きいので目をつぶる
     */
    public function updateKintaiResultShimeForMulti(string $fcmode, string $baseDate, string $employeeKbn, string $kigyoCode, string $tenpoCode, array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        $ctrl = new Tbf080Controller();
        //SQL構築
        $sql = ' UPDATE B_勤怠実績締F SET';
        $sql .= '  処理中ﾌﾗｸﾞ = (CASE WHEN :employeeKbn_1 = 1 THEN 処理中ﾌﾗｸﾞ ELSE 1 END)';
        $sql .= ' ,処理中ﾌﾗｸﾞPA = (CASE WHEN :employeeKbn_2 = 0 THEN 処理中ﾌﾗｸﾞPA ELSE 1 END)';
        $sql .= ' ,ﾕｰｻﾞID = :userId_1';
        $sql .= ' ,更新日付 = :updateDate_1';
        $sql .= ' WHERE 企業CD = :kigyoCode_1';
        $sql .= ' AND 店舗CD IN';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.店舗CD';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  INNER JOIN (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $sql .= '  AND 企業CD = :kigyoCode_2';
        }
        $sql .= '  ) WK_店舗';
        $sql .= '  ON M_店舗.企業CD = WK_店舗.企業CD';
        $sql .= '  AND M_店舗.店舗CD = WK_店舗.店舗CD';
        if ($criteria['hidKigyoCode'] !== '0') {
            $sql .= '  WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_3';
            if ($criteria['hidShoriKbn'] === $ctrl::SHORI_SHIME) {
                if ($this->notEmpty($tenpoCode)) {
                    $sql .= '  AND M_店舗.店舗CD IN (';
                    $sql .= $tenpoCode;
                    $sql .= '  )';
                }
            }
        } else {
            if ($this->notEmpty($tenpoCode)) {
                $sql .= '  WHERE M_店舗.店舗CD IN (';
                $sql .= $tenpoCode;
                $sql .= '  )';
            }
        }
        $sql .= ' )';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        $stmt->bindIntValue('employeeKbn_1', $employeeKbn);
        $stmt->bindIntValue('employeeKbn_2', $employeeKbn);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate_1', date_create()->format('Y/m/d H:i:s'));
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        }
        if ($criteria['hidKigyoCode'] !== '0') {
            $stmt->bindIntValue('kigyoCode_3', $criteria['hidKigyoCode']);
        }

        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績締F]登録処理。
     * FCｼﾞｰの場合に実行。
     *
     * @param string $fcmode     FCMode
     * @param string $baseDate   閉店基点日
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param array  $criteria   検索条件
     *                           [
     *                           '$shoriKbn' =>'処理区分',
     *                           ]
     * @return int
     * @throws AspitException DBエラー発生時
     * @noinspection DuplicatedCode 重複行がたくさん出るのを何とかしたいが、それ以外の問題が大きいので目をつぶる
     */
    public function insertKintaiResultShimeForFc(string $fcmode, string $baseDate, string $kigyoCode, string $tenpoCode, array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        $ctrl = new Tbf080Controller();
        //SQL構築
        $sql = ' INSERT INTO';
        $sql .= ' B_勤怠実績締F';
        $sql .= ' (企業CD';
        $sql .= ' ,店舗CD';
        $sql .= ' )';
        $sql .= ' SELECT';
        $sql .= '  M_店舗.企業CD';
        $sql .= ' ,M_店舗.店舗CD';
        $sql .= ' FROM M_店舗 WITH(NOLOCK)';
        $sql .= ' INNER JOIN (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $sql .= ' AND 企業CD = :kigyoCode_1';
        }
        $sql .= ' ) AS WK_店舗';
        $sql .= ' ON M_店舗.企業CD = WK_店舗.企業CD';
        $sql .= ' AND M_店舗.店舗CD = WK_店舗.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT *';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_2) AS B_勤怠実績締';
        $sql .= ' ON M_店舗.企業CD = B_勤怠実績締.企業CD';
        $sql .= ' AND M_店舗.店舗CD = B_勤怠実績締.店舗CD';
        $sql .= ' WHERE M_店舗.企業CD = :kigyoCode_3';
        if ($criteria['hidShoriKbn'] === $ctrl::SHORI_SHIME) {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_4';
            if ($this->notEmpty($tenpoCode)) {
                $sql .= ' AND M_店舗.店舗CD IN (';
                $sql .= $tenpoCode;
                $sql .= ' )';
            }
        }
        $sql .= ' AND B_勤怠実績締.企業CD IS NULL';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        }
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        if ($criteria['hidShoriKbn'] === $ctrl::SHORI_SHIME) {
            $stmt->bindIntValue('kigyoCode_4', $aspitSession->workComCode());
        }

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績締F]更新処理。
     * FCｼﾞｰの場合に実行。
     *
     * @param string $fcmode      FCMode
     * @param string $baseDate    閉店基点日
     * @param string $employeeKbn 社員区分(0:社員、1:PA)
     * @param string $kigyoCode   企業CD
     * @param string $tenpoCode   店舗CD
     * @return int
     * @throws AspitException DBエラー発生時
     * @noinspection DuplicatedCode 重複行がたくさん出るのを何とかしたいが、それ以外の問題が大きいので目をつぶる
     */
    public function updateKintaiResultShimeForFc(string $fcmode, string $baseDate, string $employeeKbn, string $kigyoCode, string $tenpoCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = ' UPDATE B_勤怠実績締F SET';
        $sql .= '  処理中ﾌﾗｸﾞ = (CASE WHEN :employeeKbn_1 = 1 THEN 処理中ﾌﾗｸﾞ ELSE 1 END)';
        $sql .= ' ,処理中ﾌﾗｸﾞPA = (CASE WHEN :employeeKbn_2 = 0 THEN 処理中ﾌﾗｸﾞPA ELSE 1 END)';
        $sql .= ' ,ﾕｰｻﾞID = :userId_1';
        $sql .= ' ,更新日付 = :updateDate_1';
        $sql .= ' WHERE 企業CD = :kigyoCode_1';
        $sql .= ' AND 店舗CD IN';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.店舗CD';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  INNER JOIN (';
        $sql .= $this->getSelectedTenpoSubQuery($fcmode, TenpoKubun::ALL, $baseDate, '');
        if ($kigyoCode !== '0') {
            $sql .= '  AND 企業CD = :kigyoCode_2';
        }
        $sql .= '  ) WK_店舗';
        $sql .= '  ON M_店舗.企業CD = WK_店舗.企業CD';
        $sql .= '  AND M_店舗.店舗CD = WK_店舗.店舗CD';
        $sql .= '  WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_3';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  AND M_店舗.店舗CD IN (';
            $sql .= $tenpoCode;
            $sql .= '  )';
        }
        $sql .= ' )';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcmode, TenpoKubun::ALL, $baseDate, '');
        $stmt->bindIntValue('employeeKbn_1', $employeeKbn);
        $stmt->bindIntValue('employeeKbn_2', $employeeKbn);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDate_1', date_create()->format('Y/m/d H:i:s'));
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        if ($kigyoCode !== '0') {
            $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        }
        $stmt->bindIntValue('kigyoCode_3', $aspitSession->workComCode());

        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [WB_勤怠締対象]登録処理。
     *
     * @param array $data  登録データ
     *                     [
     *                     'createDateTime'         =>'作成日時',
     *                     'shimeGetsudo'           =>'締月度',
     *                     'shimeTani'              =>'締単位',
     *                     'kigyoCode'              =>'企業CD',
     *                     'employeeKbn'            =>'社員区分',
     *                     'shimeFrom'              =>'締開始日',
     *                     'shimeTo'                =>'締終了日',
     *                     'baseDate'               =>'基点日',
     *                     'fcOwnerKigyoCode'       =>'FCｵｰﾅｰ企業CD',
     *                     'referenceKigyoCode'     =>'参照企業CD',
     *                     'fcmode'                 =>'FCモード',
     *                     'restoreInsertKubun'     =>'従業員マスタ復元登録区分',
     *                     'restoreExecuteKubun'    =>'従業員マスタ復元実施区分',
     *                     'touGetsudoKubun'        =>'当月度区分'
     *                     ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertKintaiShimeTarget(array $data): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO WB_勤怠締対象
(作成日時
,AspitID
,締月度
,締単位
,企業CD
,社員区分
,締開始日
,締終了日
,ﾕｰｻﾞID
,基点日
,FCｵｰﾅｰ企業CD
,参照企業CD
,fcmode
,従業員マスタ復元登録区分
,従業員マスタ復元実施区分
,当月度区分
)
VALUES
(:createDateTime
,:aspitId
,:shimeGetsudo
,:shimeTani
,:kigyoCode
,:employeeKbn
,:shimeFrom
,:shimeTo
,:userId
,:baseDate
,:fcOwnerKigyoCode
,:referenceKigyoCode
,:fcmode
,:restoreInsertKubun
,:restoreExecuteKubun
,:touGetsudoKubun
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('shimeGetsudo', $data['shimeGetsudo']);
        $stmt->bindIntValue('shimeTani', $data['shimeTani']);
        $stmt->bindIntValue('kigyoCode', $data['kigyoCode']);
        $stmt->bindIntValue('employeeKbn', $data['employeeKbn']);
        $stmt->bindStrValue('shimeFrom', $data['shimeFrom']);
        $stmt->bindStrValue('shimeTo', $data['shimeTo']);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('baseDate', $data['baseDate']);
        $stmt->bindIntValue('fcOwnerKigyoCode', $data['fcOwnerKigyoCode']);
        $stmt->bindIntValue('referenceKigyoCode', $data['referenceKigyoCode']);
        $stmt->bindIntValue('fcmode', $data['fcmode']);
        $stmt->bindIntValue('restoreInsertKubun', $data['restoreInsertKubun']);
        $stmt->bindIntValue('restoreExecuteKubun', $data['restoreExecuteKubun']);
        $stmt->bindIntValue('touGetsudoKubun', $data['touGetsudoKubun']);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_勤怠データ再計算]登録処理。
     *
     * @param array $data  登録データ
     *                     [
     *                     'createDateTime' =>'作成日時',
     *                     'fcmode'         =>'起動元',
     *                     'nengetsu'       =>'年月',
     *                     ]
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertKintaiDataReCalculation(array $data): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_勤怠データ再計算
(作成日時
,AspitID
,起動元
,WkComCD
,年月
,処理ｽﾃｰﾀｽ
,処理ｽﾃｰﾀｽ名称
)
 VALUES
(:createDateTime
,:aspitId
,:fcmode
,:wkComCd
,:nengetsu
,0
,'処理開始'
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('fcmode', $data['fcmode']);
        $stmt->bindIntValue('wkComCd', $aspitSession->workComCode());
        $stmt->bindStrValue('nengetsu', $data['nengetsu']);

        //INSERT実行＆処理ID取得
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            return $this->conn->lastInsertId();
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * [L_勤怠データ再計算]レコード取得処理。
     *
     * @param string $shoriId [L_勤怠データ再計算].[処理ID]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiDataReCalculation(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 作成日時
,処理ｽﾃｰﾀｽ
,処理ｽﾃｰﾀｽ名称
FROM L_勤怠データ再計算 WITH(NOLOCK)
WHERE 処理ID = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        return $stmt->selectFirstRow();
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * True:再計算実行可、False:再計算実行不可　を返す。
     * 対象月度が締済みかどうかチェック
     *
     * @param string $kigyoCode     企業CD
     * @param string $shimeNengetsu 締年月度
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiShimeDataForReCalculationCheck(string $kigyoCode, string $shimeNengetsu): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN (締年月度 >= :shimeNengetsu_1 AND 締年月度PA >= :shimeNengetsu_2) THEN 0 ELSE 1 END 再計算実行可否判定
,CASE WHEN 締年月度 = '' OR 締年月度 IS NULL THEN 1 ELSE 0 END 締年月度_NULL判定
,CASE WHEN 締年月度PA = '' OR 締年月度PA IS NULL THEN 1 ELSE 0 END 締年月度PA_NULL判定
FROM B_勤怠実績締F WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 店舗CD = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('shimeNengetsu_1', $shimeNengetsu);
        $stmt->bindStrValue('shimeNengetsu_2', $shimeNengetsu);
        try {
            $array = $stmt->selectFirstRow();
            if ($array['再計算実行可否判定'] === '0' && $array['締年月度_NULL判定'] === '0' && $array['締年月度PA_NULL判定'] === '0') {
                //再計算実行不可
                return false;
            } else {
                //再計算実行可
                return true;
            }
        } catch (AspitNoRecordException $e) {
            //再計算実行可
            return true;
        }
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * True:再計算実行可、False:再計算実行不可　を返す。
     * 対象企業が締処理中かどうかチェック
     *
     * @param string $kigyoCode 企業CD
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiShimeDataForReCalculationCheck2(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN SUM(処理中ﾌﾗｸﾞ) > 0 THEN 1 ELSE 0 END AS 処理中判定
,CASE WHEN SUM(処理中ﾌﾗｸﾞPA) > 0 THEN 1 ELSE 0 END AS 処理中PA判定
FROM B_勤怠実績締F WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        try {
            $array = $stmt->selectFirstRow();
            if ($array['処理中判定'] === '1' || $array['処理中PA判定'] === '1') {
                //再計算実行不可
                return false;
            } else {
                //再計算実行可
                return true;
            }
        } catch (AspitNoRecordException $e) {
            //再計算実行可
            return true;
        }
    }

    /**
     * [M_企業]レコード取得処理。
     * True:ログオン企業あり、False:ログオン企業なし　を返す。
     *
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectKigyoExistCheck(): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
FROM M_企業 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        return $stmt->selectExistData();
    }

    /**
     * [L_勤怠データ再計算]レコード取得処理。
     * 処理中があるかの判定用。
     *
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiDataReCalculationForCheckProcessing(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 処理ID
,年月
,処理ｽﾃｰﾀｽ
FROM L_勤怠データ再計算 WITH(NOLOCK)
WHERE AspitID = :aspitId_1
AND WkComCD = :wkComCd_1
ORDER BY 作成日時 DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('wkComCd_1', $aspitSession->workComCode());
        try {
            $array = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $array = array();
        }
        return $array;
    }

    /**
     * [B_勤怠実績締F]レコード取得処理。
     * 締(解除)処理中があるかの判定用。
     *
     * @param string $kigyoCode [B_勤怠実績締F].[企業CD]
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultShimeForCheckProcessing(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
FROM B_勤怠実績締F WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND (処理中ﾌﾗｸﾞ <> 0 OR 処理中ﾌﾗｸﾞPA <> 0)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * [M_店舗]レコード取得処理。
     * FCｵｰﾅｰ企業CD取得用。
     *
     * @param string $kigyoCode [M_店舗].[企業CD]
     * @param string $tenpoCode [M_店舗].[店舗CD]
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoMasterForFcOwnerKigyoCode(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FCｵｰﾅｰ企業CD
FROM M_店舗 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 店舗CD = :tenpoCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [MNT_勤怠締解除可能企業]レコード有無取得。
     * 内部設定で勤怠締解除を可能にする かつ 検索条件の従業員を表示する企業の判定用。
     *
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMNTShimeCancel(): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 企業CD
FROM MNT_勤怠締解除可能企業 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        return $stmt->selectExistData();
    }

    /**
     * [MNT_当月勤怠締日数設定]データ取得。
     * 内部設定でシステム日付が当月度の勤怠締実施を何日前から可能にするかを取得する。
     *
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時。null時。
     */
    public function selectMNTKintaiShimeDay(): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 日数
FROM MNT_当月勤怠締日数設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

}
