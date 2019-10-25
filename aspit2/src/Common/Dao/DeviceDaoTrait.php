<?php
/**
 * Aspit
 */

namespace App\Common\Dao;

//インポート
use App\Common\Enum\Device;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;

/**
 * Trait DeviceDaoTrait
 *
 * @package App\Common\Dao
 */
trait DeviceDaoTrait
{
    /**
     * [MNT_ﾃﾞﾊﾞｲｽ判定]を参照して、デバイス定数を取得する。
     *
     * @param string $userAgent ユーザエージェント文字列
     * @return int デバイス定数
     * @throws AspitException DBエラー発生時
     */
    public function selectAndGetDeviceNumber(string $userAgent): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [文字列]
,[定数]
 FROM [MNT_ﾃﾞﾊﾞｲｽ判定] WITH(NOLOCK)
 ORDER BY LEN([文字列]) DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $rows = $stmt->selectKeyValueData();

        //マスタ登録ありの場合
        foreach ($rows as $key => $value) {
            if (strContains($userAgent, $key)) {
                return (int)$value;
            }
        }
        //マスタ未登録分
        if (strContains($userAgent, 'Android')) {
            if (strContains($userAgent, 'Mobile')) {
                return Device::ANDROID_PHONE;
            } else {
                return Device::ANDROID_TABLET;
            }
        } else {
            return Device::PC;
        }
    }

    //以下はBaseAspitDaoを継承したDAOクラスだけで使われることを想定するためのもの。
    /**
     * SQL文を実行する準備を行い、プリペアドステートメントクラスのオブジェクトを返す。
     *
     * @param string $sql                SQL文。
     * @param int    $queryTimeoutSecond タイムアウト秒数
     * @param int    $recompileOption    RecompileOptionの定数（NONE(1):RECOMPILEなし、ANALYZE(2):要否を解析、FORCE(3):RECOMPILEあり）
     * @param array  $options            PDO::prepareのdriver_optionsを参照。
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitDatabaseException DBエラー発生時
     */
    abstract protected function prepare(string $sql, int $recompileOption = 0, int $queryTimeoutSecond = 0, array $options = []): AspitStatement;
}