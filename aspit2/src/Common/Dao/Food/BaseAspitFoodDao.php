<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;


//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\BaseAspitDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxEigyoshoDao;

/**
 * Aspit業務用DAOの基底クラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) getTenpoUsableShokuzaiSubQuery()を追加 by 吉村
 * @version  Rev 18.4.13  No.17_001 勤怠大改修PJ（s-682） 勤怠用DB接続からの呼び出しに対応するため、「getSelectedKigyoSubQuery()」と「getSelectedTenpoSubQuery()」に「$useTablePrefix」を追加 by 吉村
 * @version  Rev 18.7.10  No.17_001 勤怠大改修PJ（s-682） 不要となったため、Rev 18.4.13の「$useTablePrefix」を廃止「$option」を追加 by 吉村
 * @version  Rev 18.7.10  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 「getSelectedKigyoSubQuery()」と「getSelectedTenpoSubQuery()」を仕入先ログオンに対応 by 吉村
 * @version  Rev 18.8.9   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846)  「getSelectedKigyoSubQuery_shiiresaki()」SQLの修正 by 藤本
 * @version  Rev 19.3.19  No.18_015 軽減税率対応(s-57) getTenpoUsableShokuzaiSubQuery()の企業CD・店舗CD指定なしに対応、仕入先項目に不定貫対象区分・伝票明細入力対象区分を追加 by 吉村
 * @version  Rev 19.3.19  No.18_015 軽減税率対応(s-57) getTenpoUsableShokuzaiSubQuery()で企業CD・店舗CD指定なしの場合、中間テーブルを使用しないように修正 by 松尾
 * @version  Rev 19.6.21  No.18_044 食材別出荷入力の機能追加(s-858) getSelectedKigyoSubQuery_shiiresaki()、getSelectedTenpoSubQueryの$optionに「eigyoshoCode」を追加
 *                                  「bindSelectedKigyoValue_shiiresaki()」「bindSelectedTenpoValue_shiiresaki()」 を追加 by 吉村
 * @version  Rev 19.12.10 保守対応・No56 PM_食材中間データ作成エラー時自動再作成・「executeReCreateProcedure()」を追加 by 吉村
 * @version  Rev 20.9.30  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 真FC区分を絞り込み条件に含めるかオプションで指定できるように変更 by 松尾
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築 企業項目に削除予定日付を追加・仕入先項目に業者削除予定日付を追加 by 吉村
 * @version  Rev 23.4.28  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 「eigyoshoCode」に「9999:全ての営業所」を追加 by 吉村
 * @version  Rev 23.5.25  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） getTenpoUsableShokuzaiSubQuery()の店舗毎単価対応 by 廣瀬
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） getSelectedKigyoSubQuery_kigyo()とbindSelectedKigyoValue()に$option['includeOwner']を追加 by 吉村
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 帳票表示用セレクトのサブクエリ用のメソッド３つを作成 by 吉村
 * @version  Rev 23.12.4  V2A9-861 トーホー様買掛システム（2次フェーズ） 帳合先用Select処理、bind関数を追加（s-1263） by 廣瀬
 * @version  Rev 24.3.5   V2A9-276 有休管理新機能の追加（s-1106） getReportDisplaySubQuery()のバグ修正 by 吉村
 * @version  Rev 24.11.6  V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 『KIGYO_SELECTION_KIGYO_SHIIRESAKIを追加』 by 吉村
 */
abstract class BaseAspitFoodDao extends BaseAspitDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info         Aspit基盤情報。
     * @param int       $connectionNo 接続番号
     */
    public function __construct(AspitItem $info, int $connectionNo = 0)
    {
        //・BaseAspitDaoのコンストラクタを呼ぶ
        parent::__construct($info, $connectionNo);
    }

    //region 表示対象企業セレクトのサブクエリ用

    /**
     * 表示対象企業セレクトのサブクエリを生成して返却する。
     *
     * @param string $fcmode     FCMode（企業本部・店舗・SVRログオン時）、または企業店舗選択（仕入先ログオン時） 。
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           企業本部・店舗・SVRログオン時：
     *                           [
     *                           'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）
     *                           ]
     *                           仕入先ログオン時：
     *                           [
     *                           'maintenanceOnly'  => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                           ’eigyoshoCode’     => (指定営業所CD。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）
     *                           ]
     * @return string 表示対象企業セレクトのサブクエリ
     * @noinspection PhpMissingParamTypeInspection
     */
    protected function getSelectedKigyoSubQuery(string $fcmode, string $tenpoKubun, string $baseDate, string $prefix, $option = []): string
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                return $this->getSelectedKigyoSubQuery_kigyo($fcmode, $tenpoKubun, $baseDate, $prefix, $option);
            case UserType::SHIIRE:
                return $this->getSelectedKigyoSubQuery_shiiresaki($fcmode, $tenpoKubun, $baseDate, $prefix, $option);
            default:
                //管理者・メーカーは対象外
                return '';
        }
    }

    /**
     * 表示対象企業セレクトのサブクエリを生成して返却する（企業本部・店舗・SVRログオン用）。
     *
     * @param string $fcmode     FCMode。
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           [
     *                           'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）
     *                           'includeOwner'     => 0 or 1（FCザー時のみ有効・[FCｵｰﾅｰ企業CD]を含めるかどうか。0:含めない、1:含める）
     *                           ]
     * @return string 表示対象企業セレクトのサブクエリ
     */
    protected function getSelectedKigyoSubQuery_kigyo(string $fcmode, string $tenpoKubun, string $baseDate, string $prefix, array $option = []): string
    {
        //条件のデフォルト値をマージ
        $option += [
            'checkTrueFcKubun' => 1,
            'includeOwner'     => 0,
        ];
        //・SQL構築
        $sql = "SELECT";
        $sql .= " [M_企業].[企業CD]";
        $sql .= ",[M_企業].[企業名称]";
        $sql .= ",[M_企業].[企業略称]";
        $sql .= ",CASE WHEN [M_企業].[企業CD] = :${prefix}workComCode_1 THEN 0 ELSE [M_企業].[企業CD] END AS ソート用企業";
        $sql .= " FROM [M_企業] WITH(NOLOCK)";
        //・企業絞込み
        switch ($fcmode) {
            case FcMode::SVR:
                $sql .= " WHERE EXISTS ";
                $sql .= "(SELECT * FROM [M_SVR担当店舗] WITH(NOLOCK)";
                $sql .= " LEFT JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_SVR担当店舗].[企業CD]";
                $sql .= " AND [M_店舗].[店舗CD] = [M_SVR担当店舗].[店舗CD]";
                $sql .= " WHERE [M_SVR担当店舗].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :${prefix}workComCode_2";
                $sql .= " AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :${prefix}logonUserId";
                switch ($tenpoKubun) {
                    case TenpoKubun::TENPO:
                        $sql .= " AND [M_店舗].[店舗区分] = 0";
                        break;
                    case TenpoKubun::TENPO_HONBU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                        break;
                    case TenpoKubun::TENPO_HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                        break;
                    case TenpoKubun::HONBU_HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                        break;
                    case TenpoKubun::HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] = 2";
                        break;
                }
                if ($baseDate) {
                    $sql .= " AND NOT EXISTS";
                    $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                    $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                    $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                    $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                    $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                    $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                    $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
                    $sql .= "     ELSE '9999/99/99'";
                    $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
                    $sql .= ")";
                }
                $sql .= ")";
                break;
            case FcMode::FC_SER:
                $sql .= " WHERE [M_企業].[企業CD] = :${prefix}workComCode_2";
                $sql .= " OR EXISTS ";
                $sql .= "(SELECT * FROM [M_店舗] WITH(NOLOCK)";
                if ($option['includeOwner']) {
                    $sql .= " WHERE (";
                    $sql .= "([M_店舗].[FCｻﾞｰ企業CD] = :${prefix}workComCode_3 AND [M_店舗].[企業CD] = [M_企業].[企業CD])";
                    $sql .= " OR ";
                    $sql .= "([M_店舗].[企業CD] = :${prefix}workComCode_4 AND [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD])";
                    $sql .= ")";
                } else {
                    $sql .= " WHERE [M_店舗].[FCｻﾞｰ企業CD] = :${prefix}workComCode_3";
                    $sql .= " AND [M_店舗].[企業CD] = [M_企業].[企業CD]";
                }
                if ($option['checkTrueFcKubun'] === 1) {
                    $sql .= " AND [M_店舗].[真FC区分] = 1";
                }
                switch ($tenpoKubun) {
                    case TenpoKubun::TENPO:
                        $sql .= " AND [M_店舗].[店舗区分] = 0";
                        break;
                    case TenpoKubun::TENPO_HONBU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                        break;
                    case TenpoKubun::TENPO_HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                        break;
                    case TenpoKubun::HONBU_HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                        break;
                    case TenpoKubun::HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] = 2";
                        break;
                }
                if ($baseDate) {
                    $sql .= " AND NOT EXISTS";
                    $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                    $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                    $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                    $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                    $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                    $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                    $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
                    $sql .= "     ELSE '9999/99/99'";
                    $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
                    $sql .= ")";
                }
                $sql .= ")";
                break;
            case FcMode::FC_SEE:
                $sql .= " WHERE EXISTS ";
                $sql .= "(SELECT * FROM [M_店舗] WITH(NOLOCK)";
                $sql .= " WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :${prefix}workComCode_2";
                if ($option['checkTrueFcKubun'] === 1) {
                    $sql .= " AND [M_店舗].[真FC区分] = 1";
                }
                $sql .= " AND [M_店舗].[企業CD] = [M_企業].[企業CD]";
                switch ($tenpoKubun) {
                    case TenpoKubun::TENPO:
                        $sql .= " AND [M_店舗].[店舗区分] = 0";
                        break;
                    case TenpoKubun::TENPO_HONBU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                        break;
                    case TenpoKubun::TENPO_HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                        break;
                    case TenpoKubun::HONBU_HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                        break;
                    case TenpoKubun::HAISOU:
                        $sql .= " AND [M_店舗].[店舗区分] = 2";
                        break;
                }
                if ($baseDate) {
                    $sql .= " AND NOT EXISTS";
                    $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                    $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                    $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                    $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                    $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                    $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                    $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
                    $sql .= "     ELSE '9999/99/99'";
                    $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
                    $sql .= ")";
                }
                $sql .= ")";
                break;
            default: //通常
                $sql .= " WHERE [M_企業].[企業CD] = :${prefix}workComCode_2";
                break;
        }
        return $sql;
    }

    /**
     * 表示対象企業セレクトのサブクエリを生成して返却する（メーカー仕入先ログオン用）。
     *
     * @param string $kigyoTenpo 企業店舗選択。
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           [
     *                           'maintenanceOnly'  => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                           ’eigyoshoCode’     => (指定営業所CD。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）
     *                           'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                           ]
     * @return string 表示対象企業セレクトのサブクエリ
     */
    protected function getSelectedKigyoSubQuery_shiiresaki(string $kigyoTenpo, string $tenpoKubun, string $baseDate, string $prefix, array $option): string
    {
        $workBrcCode = $this->getAspitSession()->workBrcCode();

        //条件のデフォルト値をマージ
        $option += [
            'maintenanceOnly'    => 0,
            'eigyoshoCode'       => '',
            'excludeUnavailable' => 0,
        ];
        if ($option['eigyoshoCode'] === '') {
            $option['eigyoshoCode'] = $workBrcCode;
        }

        //・SQL構築
        $sql = "SELECT";
        $sql .= " [M_企業].[企業CD]";
        $sql .= ",[M_企業].[企業名称]";
        $sql .= ",[M_企業].[企業略称]";
        $sql .= ",[M_企業].[企業CD] AS ソート用企業";
        $sql .= " FROM [M_企業] WITH(NOLOCK)";
        //・企業絞込み
        $sql .= " WHERE EXISTS ";
        $sql .= "(";
        switch ($kigyoTenpo) {
            case KigyoTenpoSelection::KIGYO_SELECTION:
                //・[M_企業選択]を参照
                $sql .= "SELECT * FROM [M_企業選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]";
                $sql .= " WHERE [M_企業選択].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_企業選択].[仕入先CD] = :${prefix}workComCode_1";
                break;
            case KigyoTenpoSelection::KIGYO_SHIIRESAKI:
                //・[M_企業仕入先]を参照
                $sql .= "SELECT * FROM [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_企業仕入先].[企業CD]";
                $sql .= " WHERE [M_企業仕入先].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = :${prefix}workComCode_1";
                if ($option['maintenanceOnly']) {
                    $sql .= " AND [M_企業仕入先].[OBﾒﾝﾃ区分] IN (1, 2)";
                }
                break;
            case KigyoTenpoSelection::SHIIRE_EIGYOSHO:
                //・[M_仕入先営業所設定]を参照
                $sql .= "SELECT * FROM [M_仕入先営業所設定] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_仕入先営業所設定].[企業CD]";
                $sql .= " AND [M_店舗].[店舗CD] = [M_仕入先営業所設定].[店舗CD]";
                $sql .= " WHERE [M_仕入先営業所設定].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_仕入先営業所設定].[仕入先CD] = :${prefix}workComCode_1";
                break;
            case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION:
                //・[M_店舗仕入先選択]を参照
                $sql .= "SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_店舗].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " WHERE [M_店舗仕入先選択].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_店舗仕入先選択].[仕入先CD] = :${prefix}workComCode_1";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                break;
            case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO:
                //・[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照
                $sql .= "SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_店舗].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " LEFT JOIN [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " LEFT JOIN [M_仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " WHERE [M_店舗仕入先選択].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_店舗仕入先選択].[仕入先CD] = :${prefix}workComCode_1";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                if ($workBrcCode > 0) {
                    // 営業所ありユーザの場合
                    if (in_array($option['eigyoshoCode'], [$workBrcCode, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // ログオン営業所と同じ営業所または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode)";
                    } else {
                        // ログオン営業所と異なる営業所または営業所未設定を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1)";
                    }
                } else {
                    // 営業所なしユーザの場合
                    if (in_array($option['eigyoshoCode'], [0, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // 営業所未設定または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] IS NULL)";
                    } else {
                        // 営業所指定あり
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR ([M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode))";
                    }
                }
                break;
            case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI:
                //・[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照([M_企業仕入先]必須)
                $sql .= "SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_店舗].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " INNER JOIN [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " LEFT JOIN [M_仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " WHERE [M_店舗仕入先選択].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_店舗仕入先選択].[仕入先CD] = :${prefix}workComCode_1";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                if ($workBrcCode > 0) {
                    // 営業所ありユーザの場合
                    if (in_array($option['eigyoshoCode'], [$workBrcCode, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // ログオン営業所と同じ営業所または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode)";
                    } else {
                        // ログオン営業所と異なる営業所または営業所未設定を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1)";
                    }
                } else {
                    // 営業所なしユーザの場合
                    if (in_array($option['eigyoshoCode'], [0, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // 営業所未設定または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] IS NULL)";
                    } else {
                        // 営業所指定あり
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR ([M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode))";
                    }
                }
                break;
            case KigyoTenpoSelection::KIGYO_SELECTION_KIGYO_SHIIRESAKI:
                //・[M_企業選択]と[M_企業仕入先]を参照（TUF010向け）
                $sql .= "SELECT * FROM [M_企業選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_企業仕入先].[企業CD] = [M_企業選択].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = [M_企業選択].[仕入先CD]";
                $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
                $sql .= " ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]";
                $sql .= " WHERE [M_企業選択].[企業CD] = [M_企業].[企業CD]";
                $sql .= " AND [M_企業選択].[仕入先CD] = :${prefix}workComCode_1";
                break;
        }
        //・店舗区分
        switch ($tenpoKubun) {
            case TenpoKubun::TENPO:
                $sql .= " AND [M_店舗].[店舗区分] = 0";
                break;
            case TenpoKubun::TENPO_HONBU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                break;
            case TenpoKubun::TENPO_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                break;
            case TenpoKubun::HONBU_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                break;
            case TenpoKubun::HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] = 2";
                break;
        }
        //・閉店基点日
        if ($baseDate) {
            $sql .= " AND NOT EXISTS";
            $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
            $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
            $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
            $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
            $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
            $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
            $sql .= "     ELSE '9999/99/99'";
            $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
            $sql .= ")";
        }
        //・参照不可店舗
        if ($option['excludeUnavailable']) {
            $sql .= " AND NOT EXISTS";
            $sql .= " (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)";
            $sql .= " WHERE [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [M_店舗].[店舗CD])";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[企業CD] = :${prefix}workComCode_2";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :${prefix}logonUserId";
            $sql .= " )";
        }
        $sql .= ")";

        return $sql;
    }

    /**
     * 表示対象企業セレクトのサブクエリを生成して返却する（帳合仕入先ログオン用）。
     *
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           [
     *                           'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                           ]
     * @return string 表示対象企業セレクトのサブクエリ
     */
    protected function getSelectedKigyoSubQuery_choai(string $tenpoKubun, string $baseDate, string $prefix, array $option = []): string
    {
        //条件のデフォルト値をマージ
        $option += [
            'excludeUnavailable' => 0,
        ];

        //・SQL構築
        $sql = "SELECT";
        $sql .= " [M_企業].[企業CD]";
        $sql .= ",[M_企業].[企業名称]";
        $sql .= ",[M_企業].[企業略称]";
        $sql .= ",[M_企業].[企業CD] AS ソート用企業";
        $sql .= " FROM [M_企業] WITH(NOLOCK)";
        //・企業絞込み
        $sql .= " WHERE EXISTS ";
        $sql .= "(";
        $sql .= "SELECT * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)";
        $sql .= " INNER JOIN [M_店舗] WITH(NOLOCK)";
        $sql .= " ON [M_店舗].[企業CD] = [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD]";
        $sql .= " AND [M_店舗].[店舗CD] = [M_ﾄｰﾎｰ取引帳合先店舗関連].[店舗CD]";
        $sql .= " WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD] = [M_企業].[企業CD]";
        $sql .= " AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD] = :${prefix}workComCode_1";
        //・店舗区分
        switch ($tenpoKubun) {
            case TenpoKubun::TENPO:
                $sql .= " AND [M_店舗].[店舗区分] = 0";
                break;
            case TenpoKubun::TENPO_HONBU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                break;
            case TenpoKubun::TENPO_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                break;
            case TenpoKubun::HONBU_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                break;
            case TenpoKubun::HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] = 2";
                break;
        }
        //・閉店基点日
        if ($baseDate) {
            $sql .= " AND NOT EXISTS";
            $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
            $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
            $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
            $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
            $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
            $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
            $sql .= "     ELSE '9999/99/99'";
            $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
            $sql .= ")";
        }
        //・参照不可店舗
        if ($option['excludeUnavailable']) {
            $sql .= " AND NOT EXISTS";
            $sql .= " (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)";
            $sql .= " WHERE [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [M_店舗].[店舗CD])";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[企業CD] = :${prefix}workComCode_2";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :${prefix}logonUserId";
            $sql .= " )";
        }
        $sql .= ")";

        return $sql;
    }

    /**
     * getSelectedKigyoSubQuery()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt       プリペアドステートメントクラス。
     * @param string         $fcmode     FCMode。
     * @param string         $tenpoKubun 抽出店舗区分。
     * @param string         $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string         $prefix     パラメータプレフィックス。getSelectedKigyoSubQuery()と同じ値を設定する事。
     * @param array          $option     追加オプション。現在有効なのは、以下の通り。
     *                                   [
     *                                   'includeOwner'     => 0 or 1（FCザー時のみ有効・[FCｵｰﾅｰ企業CD]を含めるかどうか。0:含めない、1:含める）
     *                                   'isChoai'          =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
     *                                   'excludeUnavailable' =>'0 or 1（参照不可店舗を省く場合1）',
     *                                   ]
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     * @noinspection PhpSwitchWithCommonPartsInspection
     */
    protected function bindSelectedKigyoValue(AspitStatement $stmt, string $fcmode, /** @noinspection PhpUnusedParameterInspection パターン化の為 */
                                              string         $tenpoKubun, string $baseDate, string $prefix, array $option = [])
    {
        //条件のデフォルト値をマージ
        $option += [
            'includeOwner'       => 0,
            'isChoai'            => 0,
            'excludeUnavailable' => 0,
        ];
        //・ログオン情報
        $aspitSession = $this->info->getAspitSession();
        $logonUserId = $aspitSession->logonUserId();
        $workComCode = $aspitSession->workComCode();
        $workBrcCode = $aspitSession->workBrcCode();

        try {
            switch ($this->getAspitSession()->workUserType()) {
                case UserType::HONBU:
                case UserType::TENPO:
                case UserType::SVR:
                    switch ($fcmode) {
                        case FcMode::SVR:
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                            $stmt->bindStrValue("${prefix}logonUserId", $logonUserId);
                            if ($baseDate) {
                                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
                            }
                            break;
                        case FcMode::FC_SER:
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_3", $workComCode);
                            if ($option['includeOwner']) {
                                $stmt->bindIntValue("${prefix}workComCode_4", $workComCode);
                            }
                            if ($baseDate) {
                                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
                            }
                            break;
                        case FcMode::FC_SEE:
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                            if ($baseDate) {
                                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
                            }
                            break;
                        default:
                            //通常
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                            break;
                    }
                    break;
                case UserType::SHIIRE:
                    $kigyoTenpo = $fcmode;
                    if ($option['isChoai']) {
                        $this->bindSelectedKigyoValue_choai($stmt, $baseDate, $prefix, $workComCode, $option);
                    } else {
                        $this->bindSelectedKigyoValue_shiiresaki($stmt, $kigyoTenpo, $baseDate, $prefix, $workComCode, $workBrcCode, $option);
                    }
                    break;
                default:
                    //管理者・メーカーは対象外
                    break;
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * getSelectedKigyoSubQuery_shiiresaki()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt         プリペアドステートメントクラス。
     * @param string         $kigyoTenpo   企業店舗選択。
     * @param string         $baseDate     閉店基点日(yyyy/MM/dd)。
     * @param string         $prefix       パラメータプレフィックス。getSelectedKigyoSubQuery_shiiresaki()と同じ値を設定する事。
     * @param string         $workComCode  仕入先CD
     * @param string         $eigyoshoCode 指定営業所CD（0:営業所未設定、9999:全ての営業所）
     * @param array          $option       追加オプション。現在有効なのは、以下の通り。
     *                                     [
     *                                     'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                                     ]
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    protected function bindSelectedKigyoValue_shiiresaki(AspitStatement $stmt, string $kigyoTenpo, string $baseDate, string $prefix, string $workComCode, string $eigyoshoCode, array $option = []): void
    {
        //条件のデフォルト値をマージ
        $option += [
            'excludeUnavailable' => 0,
        ];

        try {
            switch ($kigyoTenpo) {
                case KigyoTenpoSelection::KIGYO_SELECTION:
                case KigyoTenpoSelection::KIGYO_SHIIRESAKI:
                case KigyoTenpoSelection::SHIIRE_EIGYOSHO:
                case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION:
                case KigyoTenpoSelection::KIGYO_SELECTION_KIGYO_SHIIRESAKI:
                    $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                    break;
                case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO:
                case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI:
                    $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                    $workBrcCode = $this->getAspitSession()->workBrcCode();
                    if ($workBrcCode > 0) {
                        if (in_array($eigyoshoCode, [$workBrcCode, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                            // 営業所ユーザ かつ ログオン営業所と同じ営業所または全ての営業所を指定
                            $stmt->bindIntValue("${prefix}eigyoshoCode", $eigyoshoCode);
                        }
                    } else {
                        if (!in_array($eigyoshoCode, [0, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                            // 営業所無しユーザ かつ 営業所指定あり
                            $stmt->bindIntValue("${prefix}eigyoshoCode", $eigyoshoCode);
                        }
                    }
                    break;
            }
            if ($baseDate) {
                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
            }
            if ($option['excludeUnavailable']) {
                $aspitSession = $this->info->getAspitSession();
                $logonUserId = $aspitSession->logonUserId();
                $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                $stmt->bindStrValue("${prefix}logonUserId", $logonUserId);
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * getSelectedKigyoSubQuery_choai()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt        プリペアドステートメントクラス。
     * @param string         $baseDate    閉店基点日(yyyy/MM/dd)。
     * @param string         $prefix      パラメータプレフィックス。getSelectedKigyoSubQuery_shiiresaki()と同じ値を設定する事。
     * @param string         $workComCode 仕入先CD
     * @param array          $option      追加オプション。現在有効なのは、以下の通り。
     *                                    [
     *                                    'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                                    ]
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    protected function bindSelectedKigyoValue_choai(AspitStatement $stmt, string $baseDate, string $prefix, string $workComCode, array $option = []): void
    {
        //条件のデフォルト値をマージ
        $option += [
            'excludeUnavailable' => 0,
        ];

        try {
            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
            if ($baseDate) {
                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
            }
            if ($option['excludeUnavailable']) {
                $aspitSession = $this->info->getAspitSession();
                $logonUserId = $aspitSession->logonUserId();
                $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                $stmt->bindStrValue("${prefix}logonUserId", $logonUserId);
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion


    //region 表示対象店舗セレクトのサブクエリ用
    /**
     * 表示対象店舗セレクトのサブクエリを生成して返却する。
     *
     * @param string $fcmode     FCMode（企業本部・店舗・SVRログオン時）、または企業店舗選択（仕入先ログオン時） 。
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           企業本部・店舗・SVRログオン時：
     *                           [
     *                           'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）
     *                           ]
     *                           仕入先ログオン時：
     *                           [
     *                           'maintenanceOnly'  => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                           ’eigyoshoCode’     => (指定営業所CD。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）
     *                           ]
     * @return string 表示対象店舗セレクトのサブクエリ
     * @noinspection PhpMissingParamTypeInspection
     */
    protected function getSelectedTenpoSubQuery(string $fcmode, string $tenpoKubun, string $baseDate, string $prefix, $option = []): string
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                return $this->getSelectedTenpoSubQuery_kigyo($fcmode, $tenpoKubun, $baseDate, $prefix, $option);
            case UserType::SHIIRE:
                return $this->getSelectedTenpoSubQuery_shiiresaki($fcmode, $tenpoKubun, $baseDate, $prefix, $option);
            default:
                //管理者・メーカーは対象外
                return '';
        }
    }

    /**
     * 表示対象店舗セレクトのサブクエリを生成して返却する（企業本部・店舗・SVRログオン用）。
     *
     * @param string $fcmode     FCMode。
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           [
     *                           'checkTrueFcKubun' => 0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）
     *                           ]
     * @return string 表示対象店舗セレクトのサブクエリ
     * @noinspection PhpIfWithCommonPartsInspection
     */
    protected function getSelectedTenpoSubQuery_kigyo(string $fcmode, string $tenpoKubun, string $baseDate, string $prefix, array $option = []): string
    {
        //条件のデフォルト値をマージ
        $option += [
            'checkTrueFcKubun' => 1,
        ];
        //・SQL構築
        $sql = "";
        if ($fcmode === FcMode::FC_SER) {
            //SELECT１つ目：自企業店舗
            $sql .= "SELECT";
            $sql .= " [M_店舗].[企業CD]";
            $sql .= ",[M_店舗].[店舗CD]";
            $sql .= ",[M_店舗].[店舗区分]";
            $sql .= ",[M_店舗].[店舗名称]";
            $sql .= ",0 AS ソート用企業";
            $sql .= " FROM [M_店舗] WITH(NOLOCK)";
            //・企業指定
            $sql .= " WHERE [M_店舗].[企業CD] = :${prefix}workComCode_1";
            //・店舗区分
            switch ($tenpoKubun) {
                case TenpoKubun::TENPO:
                    $sql .= " AND [M_店舗].[店舗区分] = 0";
                    break;
                case TenpoKubun::TENPO_HONBU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                    break;
                case TenpoKubun::TENPO_HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                    break;
                case TenpoKubun::HONBU_HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                    break;
                case TenpoKubun::HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] = 2";
                    break;
            }
            //・閉店判定
            if ($baseDate) {
                $sql .= " AND NOT EXISTS";
                $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, ISNULL([M_企業修正].[終了店舗表示期間],0), [M_店舗詳細].[aspitデータ終了日付]), 111)";
                $sql .= "     ELSE '9999/99/99'";
                $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate_1, 111)";
                $sql .= ")";
            }
            $sql .= " UNION ALL ";
            //SELECT２つ目：他企業店舗
            $sql .= "SELECT";
            $sql .= " [M_店舗].[企業CD]";
            $sql .= ",[M_店舗].[店舗CD]";
            $sql .= ",[M_店舗].[店舗区分]";
            $sql .= ",[M_店舗].[店舗名称]";
            $sql .= ",[M_店舗].[企業CD] AS ソート用企業";
            $sql .= " FROM [M_店舗] WITH(NOLOCK)";
            //・企業指定
            $sql .= " WHERE [M_店舗].[企業CD] <> :${prefix}workComCode_2";
            $sql .= " AND [M_店舗].[FCｻﾞｰ企業CD] = :${prefix}workComCode_3";
            if ($option['checkTrueFcKubun'] === 1) {
                $sql .= " AND [M_店舗].[真FC区分] = 1";
            }
            //・店舗区分
            switch ($tenpoKubun) {
                case TenpoKubun::TENPO:
                    $sql .= " AND [M_店舗].[店舗区分] = 0";
                    break;
                case TenpoKubun::TENPO_HONBU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                    break;
                case TenpoKubun::TENPO_HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                    break;
                case TenpoKubun::HONBU_HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                    break;
                case TenpoKubun::HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] = 2";
                    break;
            }
            //・閉店判定
            if ($baseDate) {
                $sql .= " AND NOT EXISTS";
                $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
                $sql .= "     ELSE '9999/99/99'";
                $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate_2, 111)";
                $sql .= ")";
            }
        } else {
            if ($fcmode === FcMode::SVR) {
                $sql .= "SELECT";
                $sql .= " [M_店舗].[企業CD]";
                $sql .= ",[M_店舗].[店舗CD]";
                $sql .= ",[M_店舗].[店舗区分]";
                $sql .= ",CASE WHEN [M_店舗].[企業CD] = :${prefix}workComCode_1 THEN [M_店舗].[店舗名称] ELSE [M_店舗].[店舗名称] + '(' + [M_企業].[企業略称] + ')' END AS 店舗名称";
                $sql .= ",CASE WHEN [M_店舗].[企業CD] = :${prefix}workComCode_2 THEN 0 ELSE [M_店舗].[企業CD] END AS ソート用企業";
                $sql .= " FROM [M_店舗] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_企業] WITH(NOLOCK)";
                $sql .= " ON [M_企業].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " WHERE EXISTS ";
                $sql .= "(SELECT * FROM [M_SVR担当店舗] WITH(NOLOCK)";
                $sql .= " WHERE [M_SVR担当店舗].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_SVR担当店舗].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND [M_SVR担当店舗].[ﾛｸﾞｲﾝ企業CD] = :${prefix}workComCode_3";
                $sql .= " AND [M_SVR担当店舗].[ﾛｸﾞｲﾝﾕｰｻﾞID] = :${prefix}logonUserId";
                $sql .= ")";
            } else {
                $sql .= "SELECT";
                $sql .= " [M_店舗].[企業CD]";
                $sql .= ",[M_店舗].[店舗CD]";
                $sql .= ",[M_店舗].[店舗区分]";
                $sql .= ",[M_店舗].[店舗名称]";
                $sql .= ",[M_店舗].[企業CD] AS ソート用企業";
                $sql .= " FROM [M_店舗] WITH(NOLOCK)";
                //・企業指定
                switch ($fcmode) {
                    case FcMode::FC_SEE:
                        $sql .= " WHERE [M_店舗].[FCｵｰﾅｰ企業CD] = :${prefix}workComCode_1";
                        if ($option['checkTrueFcKubun'] === 1) {
                            $sql .= " AND [M_店舗].[真FC区分] = 1";
                        }
                        break;
                    default: //通常
                        $sql .= " WHERE [M_店舗].[企業CD] = :${prefix}workComCode_1";
                        break;
                }
            }
            //・店舗区分
            switch ($tenpoKubun) {
                case TenpoKubun::TENPO:
                    $sql .= " AND [M_店舗].[店舗区分] = 0";
                    break;
                case TenpoKubun::TENPO_HONBU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                    break;
                case TenpoKubun::TENPO_HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                    break;
                case TenpoKubun::HONBU_HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                    break;
                case TenpoKubun::HAISOU:
                    $sql .= " AND [M_店舗].[店舗区分] = 2";
                    break;
            }
            //・閉店判定
            if ($baseDate) {
                $sql .= " AND NOT EXISTS";
                $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
                $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
                $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
                $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
                $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
                $sql .= "     ELSE '9999/99/99'";
                $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
                $sql .= ")";
            }
        }
        return $sql;
    }

    /**
     * 表示対象店舗セレクトのサブクエリを生成して返却する（メーカー仕入先ログオン用）。
     *
     * @param string $kigyoTenpo 企業店舗選択。
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           [
     *                           'maintenanceOnly'  => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                           ’eigyoshoCode’     => (指定営業所CD。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）
     *                           'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                           ]
     * @return string 表示対象店舗セレクトのサブクエリ
     */
    protected function getSelectedTenpoSubQuery_shiiresaki(string $kigyoTenpo, string $tenpoKubun, string $baseDate, string $prefix, array $option): string
    {
        $workBrcCode = $this->getAspitSession()->workBrcCode();

        //条件のデフォルト値をマージ
        $option += [
            'maintenanceOnly'    => 0,
            'eigyoshoCode'       => '',
            'excludeUnavailable' => 0,
        ];
        if ($option['eigyoshoCode'] === '') {
            $option['eigyoshoCode'] = $workBrcCode;
        }

        //・SQL構築
        $sql = "SELECT";
        $sql .= " [M_店舗].[企業CD]";
        $sql .= ",[M_店舗].[店舗CD]";
        $sql .= ",[M_店舗].[店舗区分]";
        $sql .= ",[M_店舗].[店舗名称]";
        $sql .= ",[M_店舗].[企業CD] AS ソート用企業";
        $sql .= " FROM [M_店舗] WITH(NOLOCK)";
        //・企業絞込み
        $sql .= " WHERE EXISTS ";
        $sql .= "(";
        switch ($kigyoTenpo) {
            case KigyoTenpoSelection::KIGYO_SELECTION:
                //・[M_企業選択]を参照
                $sql .= "SELECT * FROM [M_企業選択] WITH(NOLOCK)";
                $sql .= " WHERE [M_企業選択].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_企業選択].[仕入先CD] = :${prefix}workComCode_1";
                break;
            case KigyoTenpoSelection::KIGYO_SHIIRESAKI:
                //・[M_企業仕入先]を参照
                $sql .= "SELECT * FROM [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " WHERE [M_企業仕入先].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = :${prefix}workComCode_1";
                if ($option['maintenanceOnly']) {
                    $sql .= " AND [M_企業仕入先].[OBﾒﾝﾃ区分] IN (1, 2)";
                }
                break;
            case KigyoTenpoSelection::SHIIRE_EIGYOSHO:
                //・[M_仕入先営業所設定]を参照
                $sql .= "SELECT * FROM [M_仕入先営業所設定] WITH(NOLOCK)";
                $sql .= " WHERE [M_仕入先営業所設定].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND [M_仕入先営業所設定].[仕入先CD] = :${prefix}workComCode_1";
                break;
            case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION:
                //・[M_店舗仕入先選択]を参照
                $sql .= "SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                $sql .= " WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND [M_店舗仕入先選択].[仕入先CD] = :${prefix}workComCode_1";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                break;
            case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO:
                //・[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照
                $sql .= "SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                $sql .= " LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " LEFT JOIN [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " LEFT JOIN [M_仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND [M_店舗仕入先選択].[仕入先CD] = :${prefix}workComCode_1";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                if ($workBrcCode > 0) {
                    // 営業所ありユーザの場合
                    if (in_array($option['eigyoshoCode'], [$workBrcCode, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // ログオン営業所と同じ営業所または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode)";
                    } else {
                        // ログオン営業所と異なる営業所または営業所未設定を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1)";
                    }
                } else {
                    // 営業所なしユーザの場合
                    if (in_array($option['eigyoshoCode'], [0, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // 営業所未設定または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] IS NULL)";
                    } else {
                        // 営業所指定あり
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR ([M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode))";
                    }
                }
                break;
            case KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI:
                //・[M_店舗仕入先選択]と[M_仕入先営業所設定]を参照([M_企業仕入先]必須)
                $sql .= "SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]";
                $sql .= " AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]";
                $sql .= " LEFT JOIN [M_仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]";
                $sql .= " WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]";
                $sql .= " AND [M_店舗仕入先選択].[仕入先CD] = :${prefix}workComCode_1";
                $sql .= " AND [M_店舗仕入先選択].[店舗CD] > 0";
                if ($workBrcCode > 0) {
                    // 営業所ありユーザの場合
                    if (in_array($option['eigyoshoCode'], [$workBrcCode, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // ログオン営業所と同じ営業所または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode)";
                    } else {
                        // ログオン営業所と異なる営業所または営業所未設定を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1)";
                    }
                } else {
                    // 営業所なしユーザの場合
                    if (in_array($option['eigyoshoCode'], [0, SelectboxEigyoshoDao::ALL_EIGYOSHO])) {
                        // 営業所未設定または全ての営業所を指定
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR [M_仕入先営業所設定].[営業所CD] IS NULL)";
                    } else {
                        // 営業所指定あり
                        $sql .= " AND ([M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1 OR ([M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1 AND [M_仕入先営業所設定].[営業所CD] = :${prefix}eigyoshoCode))";
                    }
                }
                break;
            case KigyoTenpoSelection::KIGYO_SELECTION_KIGYO_SHIIRESAKI:
                //・[M_企業選択]と[M_企業仕入先]を参照（TUF010向け・使われない想定）
                $sql .= "SELECT * FROM [M_企業選択] WITH(NOLOCK)";
                $sql .= " INNER JOIN [M_企業仕入先] WITH(NOLOCK)";
                $sql .= " ON [M_企業仕入先].[企業CD] = [M_企業選択].[企業CD]";
                $sql .= " AND [M_企業仕入先].[仕入先CD] = [M_企業選択].[仕入先CD]";
                $sql .= " WHERE [M_企業選択].[企業CD] = [M_店舗].[企業CD]";
                $sql .= " AND [M_企業選択].[仕入先CD] = :${prefix}workComCode_1";
                break;
        }
        //・店舗区分
        switch ($tenpoKubun) {
            case TenpoKubun::TENPO:
                $sql .= " AND [M_店舗].[店舗区分] = 0";
                break;
            case TenpoKubun::TENPO_HONBU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                break;
            case TenpoKubun::TENPO_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                break;
            case TenpoKubun::HONBU_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                break;
            case TenpoKubun::HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] = 2";
                break;
        }
        //・閉店基点日
        if ($baseDate) {
            $sql .= " AND NOT EXISTS";
            $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
            $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
            $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
            $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
            $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
            $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
            $sql .= "     ELSE '9999/99/99'";
            $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
            $sql .= ")";
        }
        //・参照不可店舗
        if ($option['excludeUnavailable']) {
            $sql .= " AND NOT EXISTS";
            $sql .= " (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)";
            $sql .= " WHERE [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [M_店舗].[店舗CD])";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[企業CD] = :${prefix}workComCode_2";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :${prefix}logonUserId";
            $sql .= " )";
        }
        $sql .= ")";

        return $sql;
    }

    /**
     * 表示対象店舗セレクトのサブクエリを生成して返却する（帳合仕入先ログオン用）。
     *
     * @param string $tenpoKubun 抽出店舗区分。
     * @param string $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string $prefix     パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param array  $option     追加オプション。現在有効なのは、以下の通り。
     *                           [
     *                           'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                           ]
     * @return string 表示対象店舗セレクトのサブクエリ
     */
    protected function getSelectedTenpoSubQuery_choai(string $tenpoKubun, string $baseDate, string $prefix, array $option = []): string
    {
        //条件のデフォルト値をマージ
        $option += [
            'excludeUnavailable' => 0,
        ];

        //・SQL構築
        $sql = "SELECT";
        $sql .= " [M_店舗].[企業CD]";
        $sql .= ",[M_店舗].[店舗CD]";
        $sql .= ",[M_店舗].[店舗区分]";
        $sql .= ",[M_店舗].[店舗名称]";
        $sql .= ",[M_店舗].[企業CD] AS ソート用企業";
        $sql .= " FROM [M_店舗] WITH(NOLOCK)";
        //・企業絞込み
        $sql .= " WHERE EXISTS ";
        $sql .= "(";
        $sql .= "SELECT * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)";
        $sql .= " WHERE [M_ﾄｰﾎｰ取引帳合先店舗関連].[企業CD] = [M_店舗].[企業CD]";
        $sql .= " AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[店舗CD] = [M_店舗].[店舗CD]";
        $sql .= " AND [M_ﾄｰﾎｰ取引帳合先店舗関連].[帳合仕入先CD] = :${prefix}workComCode_1";
        //・店舗区分
        switch ($tenpoKubun) {
            case TenpoKubun::TENPO:
                $sql .= " AND [M_店舗].[店舗区分] = 0";
                break;
            case TenpoKubun::TENPO_HONBU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 1)";
                break;
            case TenpoKubun::TENPO_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (0, 2)";
                break;
            case TenpoKubun::HONBU_HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] IN (1, 2)";
                break;
            case TenpoKubun::HAISOU:
                $sql .= " AND [M_店舗].[店舗区分] = 2";
                break;
        }
        //・閉店基点日
        if ($baseDate) {
            $sql .= " AND NOT EXISTS";
            $sql .= "(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)";
            $sql .= " LEFT JOIN [M_企業修正] WITH(NOLOCK)";
            $sql .= " ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]";
            $sql .= " WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]";
            $sql .= " AND CASE WHEN [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'";
            $sql .= "     THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitデータ終了日付]), 111)";
            $sql .= "     ELSE '9999/99/99'";
            $sql .= "     END < CONVERT(VARCHAR, :${prefix}baseDate, 111)";
            $sql .= ")";
        }
        //・参照不可店舗
        if ($option['excludeUnavailable']) {
            $sql .= " AND NOT EXISTS";
            $sql .= " (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)";
            $sql .= " WHERE [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [M_店舗].[企業CD]";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [M_店舗].[店舗CD])";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[企業CD] = :${prefix}workComCode_2";
            $sql .= " AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :${prefix}logonUserId";
            $sql .= " )";
        }
        $sql .= ")";

        return $sql;
    }

    /**
     * getSelectedTenpoSubQuery()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt       プリペアドステートメントクラス。
     * @param string         $fcmode     FCMode。
     * @param string         $tenpoKubun 抽出店舗区分。
     * @param string         $baseDate   閉店基点日(yyyy/MM/dd)。
     * @param string         $prefix     パラメータプレフィックス。getSelectedTenpoSubQuery()と同じ値を設定する事。
     * @param array          $option     追加オプション。現在有効なのは、以下の通り。
     *                                   [
     *                                   'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                                   ]
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     * @noinspection PhpSwitchWithCommonPartsInspection
     */
    protected function bindSelectedTenpoValue(AspitStatement $stmt, string $fcmode, /** @noinspection PhpUnusedParameterInspection パターン化の為 */
                                              string         $tenpoKubun, string $baseDate, string $prefix, array $option = [])
    {
        //・ログオン情報
        $aspitSession = $this->info->getAspitSession();
        $logonUserId = $aspitSession->logonUserId();
        $workComCode = $aspitSession->workComCode();
        $workBrcCode = $aspitSession->workBrcCode();

        try {
            switch ($this->getAspitSession()->workUserType()) {
                case UserType::HONBU:
                case UserType::TENPO:
                case UserType::SVR:
                    switch ($fcmode) {
                        case FcMode::SVR:
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_3", $workComCode);
                            $stmt->bindStrValue("${prefix}logonUserId", $logonUserId);
                            if ($baseDate) {
                                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
                            }
                            break;
                        case FcMode::FC_SER:
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                            $stmt->bindIntValue("${prefix}workComCode_3", $workComCode);
                            if ($baseDate) {
                                $stmt->bindStrValue("${prefix}baseDate_1", $baseDate);
                                $stmt->bindStrValue("${prefix}baseDate_2", $baseDate);
                            }
                            break;
                        default:
                            //通常とFCジー
                            $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
                            if ($baseDate) {
                                $stmt->bindStrValue("${prefix}baseDate", $baseDate);
                            }
                            break;
                    }
                    break;
                case UserType::SHIIRE:
                    $kigyoTenpo = $fcmode;
                    $this->bindSelectedTenpoValue_shiiresaki($stmt, $kigyoTenpo, $baseDate, $prefix, $workComCode, $workBrcCode, $option);
                    break;
                default:
                    //管理者・メーカーは対象外
                    break;
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * getSelectedTenpoSubQuery_shiiresaki()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt        プリペアドステートメントクラス。
     * @param string         $kigyoTenpo  企業店舗選択。
     * @param string         $baseDate    閉店基点日(yyyy/MM/dd)。
     * @param string         $prefix      パラメータプレフィックス。getSelectedTenpoSubQuery_shiiresaki()と同じ値を設定する事。
     * @param string         $workComCode 仕入先CD
     * @param string         $workBrcCode 営業所CD
     * @param array          $option      追加オプション。現在有効なのは、以下の通り。
     *                                    [
     *                                    'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                                    ]
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    protected function bindSelectedTenpoValue_shiiresaki(AspitStatement $stmt, string $kigyoTenpo, string $baseDate, string $prefix, string $workComCode, string $workBrcCode, array $option = []): void
    {
        //内部処理は同じ
        $this->bindSelectedKigyoValue_shiiresaki($stmt, $kigyoTenpo, $baseDate, $prefix, $workComCode, $workBrcCode, $option);
    }

    /**
     * getSelectedTenpoSubQuery_choai()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt        プリペアドステートメントクラス。
     * @param string         $baseDate    閉店基点日(yyyy/MM/dd)。
     * @param string         $prefix      パラメータプレフィックス。getSelectedTenpoSubQuery_shiiresaki()と同じ値を設定する事。
     * @param string         $workComCode 仕入先CD
     * @param array          $option      追加オプション。現在有効なのは、以下の通り。
     *                                    [
     *                                    'excludeUnavailable' => 0 or 1（参照不可店舗除外フラグ 参照不可店舗を省く場合1）
     *                                    ]
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    protected function bindSelectedTenpoValue_choai(AspitStatement $stmt, string $baseDate, string $prefix, string $workComCode, array $option = []): void
    {
        //内部処理は同じ
        $this->bindSelectedKigyoValue_choai($stmt, $baseDate, $prefix, $workComCode, $option);
    }

    //endregion


    //region 帳票表示用セレクトのサブクエリ用
    /**
     * [M_帳票表示設定]の取得処理
     *
     * @return array [M_帳票表示設定]
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectReportDisplaySetting(): array
    {
        $aspitSession = $this->getAspitSession();
        $sql = <<<SQL
SELECT TOP 1
 [企業CD]
,[店舗CD]
,ISNULL([表示ﾌﾗｸﾞL], 1) AS 表示ﾌﾗｸﾞL
,ISNULL([表示名称区分L], 1) AS 表示名称区分L
,ISNULL([表示ﾌﾗｸﾞR], 1) AS 表示ﾌﾗｸﾞR
,ISNULL([表示名称区分R], 1) AS 表示名称区分R
 FROM [M_帳票表示設定] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [店舗CD] IN (0, :workBrcCode)
 ORDER BY
 [店舗CD] DESC
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '企業CD'        => $aspitSession->workComCode(),
                '店舗CD'        => $aspitSession->workBrcCode(),
                '表示ﾌﾗｸﾞL'     => 1,
                '表示名称区分L' => 1,
                '表示ﾌﾗｸﾞR'     => 1,
                '表示名称区分R' => 1,
            ];
        }
    }

    /**
     * 帳票表示用セレクトのサブクエリを生成して返却する。
     *
     * VB.NetのControlMReportDisplaySetting.vbを参考に実装
     *
     * @param string $fcmode FCMode。
     * @param array  $item   selectReportDisplaySetting()で取得した[M_帳票表示設定]
     * @param string $prefix パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @return string
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function getReportDisplaySubQuery(string $fcmode, array $item, string $prefix): string
    {
        $aspitSession = $this->getAspitSession();

        //呼出条件に応じた設定
        $fcTenpoType = '';
        $xRLabel = "''";
        if ($aspitSession->workUserType() == UserType::TENPO) {
            $sql = <<<SQL
SELECT
 CASE WHEN [FCｵｰﾅｰ企業CD] <> 0
 THEN 1
 ELSE 2
 END AS 店舗のFC状況
 FROM [M_店舗] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [店舗CD] = :workBrcCode
 AND [真FC区分] = 1
 AND ([FCｵｰﾅｰ企業CD] <> 0 OR [FCｻﾞｰ企業CD] <> 0)
SQL;
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
            try {
                if ($stmt->selectCaluculateFirst() === 1) {
                    $fcTenpoType = 'FCオーナー企業あり';
                } else {
                    $fcTenpoType = 'FCザー企業あり';
                }
                $xRLabel = "'企業(R)'";
            } catch (AspitNoRecordException $e) {
                $fcTenpoType = '通常';
                $item['表示ﾌﾗｸﾞR'] = 0;
            }
        } else {
            if ($fcmode === FcMode::NORMAL || $fcmode === FcMode::SVR) {
                $item['表示ﾌﾗｸﾞR'] = 0;
            } else {
                switch ($fcmode) {
                    case FcMode::FC_SEE:
                        $xRLabel = "'企業(R)'";
                        break;
                    case FcMode::FC_SER:
                        $xRLabel = "'企業(E)'";
                        break;
                }
            }
        }

        //"SELECT 0 AS [企業CD],0 AS [店舗CD],0 AS 企業Lコード,'' AS 企業L名称,'' AS 企業Rラベル,0 AS 企業Rコード,'' AS 企業R名称"
        //を置き替えるサブクエリ作成
        $sql = "SELECT";
        $sql .= " [M_店舗].[企業CD]";
        $sql .= ",[M_店舗].[店舗CD]";
        if ($item['表示ﾌﾗｸﾞL']) {
            $sql .= ",企業L.[企業CD] AS 企業Lコード";
            switch ($item['表示名称区分L']) {
                case 0: //企業名称
                    $sql .= ",企業L.[企業名称] AS 企業L名称";
                    break;
                case 1: //企業略称
                    $sql .= ",企業L.[企業略称] AS 企業L名称";
                    break;
            }
        } else {
            $sql .= ",NULL AS 企業Lコード";
            $sql .= ",NULL AS 企業L名称";
        }
        if ($item['表示ﾌﾗｸﾞR']) {
            if ($item['表示ﾌﾗｸﾞL']) {
                $sql .= ",CASE WHEN 企業L.[企業CD] = 企業R.[企業CD] THEN NULL ELSE $xRLabel END AS 企業Rラベル";
                $sql .= ",CASE WHEN 企業L.[企業CD] = 企業R.[企業CD] THEN NULL ELSE 企業R.[企業CD] END AS 企業Rコード";
                switch ($item['表示名称区分R']) {
                    case 0: //企業名称
                        $sql .= ",CASE WHEN 企業L.[企業CD] = 企業R.[企業CD] THEN NULL ELSE 企業R.[企業名称] END AS 企業R名称";
                        break;
                    case 1: //企業略称
                        $sql .= ",CASE WHEN 企業L.[企業CD] = 企業R.[企業CD] THEN NULL ELSE 企業R.[企業略称] END AS 企業R名称";
                        break;
                }
            } else {
                $sql .= ",$xRLabel AS 企業Rラベル";
                $sql .= ",企業R.[企業CD] AS 企業Rコード";
                switch ($item['表示名称区分R']) {
                    case 0: //企業名称
                        $sql .= ",企業R.[企業名称] AS 企業R名称";
                        break;
                    case 1: //企業略称
                        $sql .= ",企業R.[企業略称] AS 企業R名称";
                        break;
                }
            }
        } else {
            $sql .= ",NULL AS 企業Rラベル";
            $sql .= ",NULL AS 企業Rコード";
            $sql .= ",NULL AS 企業R名称";
        }
        if ($fcmode === FcMode::SVR) {
            $sql .= ",CASE WHEN [M_店舗].[企業CD] = :${prefix}workComCode_1 THEN [M_店舗].[店舗名称] ELSE [M_店舗].[店舗名称] + '(' + 企業R.[企業略称] + ')' END AS 店舗名称";
        } else {
            $sql .= ",[M_店舗].[店舗名称] AS 店舗名称";
        }
        $sql .= " FROM [M_店舗] WITH(NOLOCK)";
        //企業L と 企業R の JOIN
        if ($aspitSession->workUserType() == UserType::TENPO) {
            //店舗ユーザの場合
            switch ($fcTenpoType) {
                case '通常':
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業L WITH(NOLOCK)";
                        $sql .= " ON 企業L.[企業CD] = [M_店舗].[企業CD]";
                    }
                    break;
                case 'FCオーナー企業あり':
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業L WITH(NOLOCK)";
                        $sql .= " ON 企業L.[企業CD] = CASE WHEN [M_店舗].[真FC区分] = 0 THEN [M_店舗].[企業CD] ELSE [M_店舗].[FCｵｰﾅｰ企業CD] END";
                    }
                    if ($item['表示ﾌﾗｸﾞR']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業R WITH(NOLOCK)";
                        $sql .= " ON 企業R.[企業CD] = [M_店舗].[企業CD]";
                    }
                    break;
                case 'FCザー企業あり':
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業L WITH(NOLOCK)";
                        $sql .= " ON 企業L.[企業CD] = [M_店舗].[企業CD";
                    }
                    if ($item['表示ﾌﾗｸﾞR']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業R WITH(NOLOCK)";
                        $sql .= " ON 企業R.[企業CD] = CASE WHEN [M_店舗].[真FC区分] = 0 THEN [M_店舗].[企業CD] ELSE [M_店舗].[FCｻﾞｰ企業CD] END";
                    }
                    break;
            }
        } else {
            //店舗ユーザ以外の場合
            switch ($fcmode) {
                case FcMode::NORMAL:
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業L WITH(NOLOCK)";
                        $sql .= " ON 企業L.[企業CD] = [M_店舗].[企業CD]";
                    }
                    break;
                case FcMode::FC_SEE:
                case FcMode::FC_SER:
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業L WITH(NOLOCK)";
                        $sql .= " ON 企業L.[企業CD] = :${prefix}workComCode_2";
                    }
                    if ($item['表示ﾌﾗｸﾞR']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業R WITH(NOLOCK)";
                        $sql .= " ON 企業R.[企業CD] = [M_店舗].[企業CD]";
                    }
                    break;
                case FcMode::SVR:
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $sql .= " LEFT JOIN [M_企業] AS 企業L WITH(NOLOCK)";
                        $sql .= " ON 企業L.[企業CD] = :${prefix}workComCode_2";
                    }
                    $sql .= " LEFT JOIN [M_企業] AS 企業R WITH(NOLOCK)";
                    $sql .= " ON 企業R.[企業CD] = [M_店舗].[企業CD]";
                    break;
            }
        }
        return $sql;
    }

    /**
     * getSelectedTenpoSubQuery()用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt   プリペアドステートメントクラス。
     * @param string         $fcmode FCMode。
     * @param array          $item   selectReportDisplaySetting()で取得した[M_帳票表示設定]
     * @param string         $prefix パラメータプレフィックス。getReportDisplaySubQuery()と同じ値を設定する事。
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    protected function bindReportDisplayValue(AspitStatement $stmt, string $fcmode, array $item, string $prefix)
    {
        //・ログオン情報
        $aspitSession = $this->info->getAspitSession();
        $workComCode = $aspitSession->workComCode();

        try {
            if ($fcmode === FcMode::SVR) {
                $stmt->bindIntValue("${prefix}workComCode_1", $workComCode);
            }
            if ($aspitSession->workUserType() != UserType::TENPO) {
                if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER || $fcmode === FcMode::SVR) {
                    if ($item['表示ﾌﾗｸﾞL']) {
                        $stmt->bindIntValue("${prefix}workComCode_2", $workComCode);
                    }
                }
            }
        } catch (AspitDatabaseArgumentException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }


    //endregion


    //region 店舗使用食材のサブクエリ用
    /**
     * 店舗使用食材のサブクエリを生成して返却する（中間のテンポラリテーブルを使用）。
     *
     * この関数の使い方の詳細は、doc/店舗使用食材のサブクエリについて.md を参照。
     *
     * @param string $kigyoCode     企業CD。
     * @param string $tenpoCode     店舗CD。
     * @param array  $option        オプション項目。取得項目のグループを指定する。
     *                              [
     *                              'kigyo'                => 企業項目の取得時はtrue,
     *                              'shiiresaki'           => 仕入先項目の取得時はtrue,
     *                              'deliveryPatten'       => 配送パターン項目の取得時はtrue,（スペルミスだが、リリース済みのため対応保留）
     *                              'baika'                => 売価項目の取得時はtrue,
     *                              'hacchuAmountLimit'    => 発注量制限数項目の取得時はtrue
     *                              'perTenpo'             => 店舗毎単価項目の取得時はtrue（shiiresaki、baikaがtrueであること前提、そうでない場合AspitDatabaseArgumentException）
     *                              'disableAddedDelivery' => 追加配送パターンを参照しない場合はtrue
     *                              ]
     * @return string 店舗使用食材のサブクエリ
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection PhpIfWithCommonPartsInspection
     */
    protected function getTenpoUsableShokuzaiSubQuery(string $kigyoCode, string $tenpoCode, array $option): string
    {
        $option += [
            'kigyo'                => false,
            'shiiresaki'           => false,
            'deliveryPatten'       => false,
            'baika'                => false,
            'hacchuAmountLimit'    => false,
            'perTenpo'             => false,
            'disableAddedDelivery' => false,
        ];

        if ($option['perTenpo']) {
            if (!$option['shiiresaki'] || !$option['baika']) {
                throw new AspitDatabaseArgumentException('perTenpoが有効な場合、shiiresakiとbaikaが必須です');
            }
        }

        if ($kigyoCode > 0 && $tenpoCode > 0) {
            //各テーブルのレコード有無などの情報を取得する（企業CD・店舗CD指定あり）
            $existsList = $this->selectRecordExistsList_useTempTable($kigyoCode, $tenpoCode, $option);
            if ($existsList['食材中間テーブル生成']) {
                $this->insertTemporaryTable($kigyoCode, $tenpoCode);
            }
        } else {
            //各テーブルのレコード有無などの情報を取得する（店舗CD、または企業CD指定なし）
            $existsList = $this->selectRecordExistsList_notUseTempTable($kigyoCode, $option);
        }

        //-------------------------------//
        // 必須項目
        // ・企業CD
        // ・店舗CD
        // ・企業食材CD
        // ・開始日
        // ・終了日
        //-------------------------------//
        $sql = <<<PARTS
SELECT
  WK_企業店舗食材.企業CD
, WK_企業店舗食材.店舗CD
, M_企業食材.企業食材CD
PARTS;

        if ($option['baika']) {
            if ($existsList['M_店舗仕入単価設定']) {
                $sql .= <<<PARTS
, CASE WHEN WK_企業店舗食材.開始日 > ISNULL(TMP_M_業者企業食材.開始日,'0000/00/00')
  THEN
    CASE WHEN WK_企業店舗食材.開始日 > ISNULL(VM_店舗仕入単価設定.開始日,'0000/00/00')
    THEN WK_企業店舗食材.開始日
    ELSE ISNULL(VM_店舗仕入単価設定.開始日,'0000/00/00')
    END
  ELSE
    CASE WHEN ISNULL(TMP_M_業者企業食材.開始日,'0000/00/00') > ISNULL(VM_店舗仕入単価設定.開始日,'0000/00/00')
    THEN ISNULL(TMP_M_業者企業食材.開始日,'0000/00/00')
    ELSE ISNULL(VM_店舗仕入単価設定.開始日,'0000/00/00')
    END
  END AS 開始日
, CASE WHEN WK_企業店舗食材.終了日 < ISNULL(TMP_M_業者企業食材.終了日,'9999/99/99')
  THEN
    CASE WHEN WK_企業店舗食材.終了日 < ISNULL(VM_店舗仕入単価設定.終了日,'9999/99/99')
    THEN WK_企業店舗食材.終了日
    ELSE ISNULL(VM_店舗仕入単価設定.終了日,'9999/99/99')
    END
  ELSE
    CASE WHEN ISNULL(TMP_M_業者企業食材.終了日,'9999/99/99') < ISNULL(VM_店舗仕入単価設定.終了日,'9999/99/99')
    THEN ISNULL(TMP_M_業者企業食材.終了日,'9999/99/99')
    ELSE ISNULL(VM_店舗仕入単価設定.終了日,'9999/99/99')
    END
  END AS 終了日
PARTS;
            } else {
                //M_店舗仕入単価設定なし
                $sql .= <<<PARTS
, CASE WHEN WK_企業店舗食材.開始日 > ISNULL(TMP_M_業者企業食材.開始日,'0000/00/00')
  THEN WK_企業店舗食材.開始日
  ELSE ISNULL(TMP_M_業者企業食材.開始日,'0000/00/00')
  END AS 開始日
, CASE WHEN WK_企業店舗食材.終了日 < ISNULL(TMP_M_業者企業食材.終了日,'9999/99/99')
  THEN WK_企業店舗食材.終了日
  ELSE ISNULL(TMP_M_業者企業食材.終了日,'9999/99/99')
  END AS 終了日
PARTS;
            }
        } else {
            //売価項目取得なし
            $sql .= <<<PARTS
, WK_企業店舗食材.開始日
, WK_企業店舗食材.終了日
PARTS;
        }

        if ($option['kigyo']) {
            //-------------------------------//
            // 企業項目
            // ・企業名称
            // ・店舗名称
            // ・業態CD
            // ・FAX番号
            // ・FC区分
            // ・FCｵｰﾅｰ企業CD
            // ・企業食材名称
            // ・企業食材ｶﾅ名称
            // ・半製品区分
            // ・大分類CD
            // ・中分類CD
            // ・調理単位CD
            // ・調理倍率
            // ・棚番CD
            // ・本部在庫単位
            // ・本部発注単位
            // ・本部入数
            // ・新振替単価開始日
            // ・振替単価適用区分
            // ・振替単価
            // ・新振替単価適用区分
            // ・新振替単価
            // ・半製品原価
            // ・本部配送ﾊﾟﾀｰﾝCD
            // ・ロス管理対象区分
            // ・新半製品開始日
            // ・新半製品原価
            // ・更新日付
            // ・半製品取扱開始日
            // ・半製品取扱終了日
            // ・自社管理項目
            // ・小分け対象ﾌﾗｸﾞ
            // ・削除予定日付
            //-------------------------------//
            $sql .= <<<PARTS
, ISNULL(M_企業.企業名称, '') AS 企業名称
, ISNULL(M_店舗.店舗名称, '') AS 店舗名称
, M_店舗.業態CD
, ISNULL(M_店舗.FAX番号, '') AS FAX番号
, M_店舗.FC区分
, M_店舗.FCｵｰﾅｰ企業CD
, ISNULL(M_企業食材.企業食材名称, '') AS 企業食材名称
, ISNULL(M_企業食材.企業食材ｶﾅ名称, '') AS 企業食材ｶﾅ名称
, M_企業食材.半製品区分
, M_企業食材.大分類CD
, M_企業食材.中分類CD
, M_企業食材.調理単位CD
, M_企業食材.調理倍率
, M_企業食材.棚番CD
, M_企業食材.本部在庫単位
, M_企業食材.本部発注単位
, M_企業食材.本部入数
, ISNULL(M_企業食材.新振替単価開始日, '9999/99/99') AS 新振替単価開始日
, M_企業食材.振替単価適用区分
, M_企業食材.振替単価
, M_企業食材.新振替単価適用区分
, M_企業食材.新振替単価
, M_企業食材.半製品原価
, M_企業食材.本部配送ﾊﾟﾀｰﾝCD
, M_企業食材.ロス管理対象区分
, ISNULL(M_企業食材.新半製品開始日, '9999/99/99') AS 新半製品開始日
, M_企業食材.新半製品原価
, M_企業食材.更新日付
, ISNULL(M_企業食材.半製品取扱開始日, '0000/00/00') AS 半製品取扱開始日
, ISNULL(M_企業食材.半製品取扱終了日, '9999/99/99') AS 半製品取扱終了日
, ISNULL(M_企業食材.自社管理項目, '') AS 自社管理項目
, M_企業食材.小分け対象ﾌﾗｸﾞ
, ISNULL(M_企業食材.削除予定日付, '9999/99/99') AS 削除予定日付
PARTS;
        }

        if ($option['shiiresaki']) {
            //-------------------------------//
            // 仕入先項目
            // ・食材ID
            // ・食材ID枝番
            // ・仕入先CD
            // ・自動検品区分
            // ・取扱終了日_在庫
            // ・配送区分
            // ・配送部門CD
            // ・配送部門名称
            // ・業者食材CD
            // ・業者食材名称
            // ・業者食材ｶﾅ名称
            // ・規格
            // ・規格ｶﾅ名称
            // ・取扱開始日
            // ・取扱終了日
            // ・業者本部旧売価
            // ・業者本部新売価
            // ・業者店舗旧売価
            // ・業者店舗新売価
            // ・業者前回本部旧売価
            // ・業者前回本部新売価
            // ・業者前回店舗旧売価
            // ・業者前回店舗新売価
            // ・業者店舗旧単価適用区分
            // ・業者店舗新単価適用区分
            // ・新単価開始日
            // ・本部旧売価
            // ・本部新売価
            // ・店舗旧売価
            // ・店舗新売価
            // ・店舗旧単価適用区分
            // ・店舗新単価適用区分
            // ・前回本部旧売価
            // ・前回本部新売価
            // ・前回店舗旧売価
            // ・前回店舗新売価
            // ・発注入数
            // ・発注単位
            // ・元店舗旧売価
            // ・元店舗新売価
            // ・単価単位
            // ・消費税区分
            // ・消費税率区分
            // ・新消費税区分
            // ・新消費税区分開始日
            // ・発注区分
            // ・諸口区分
            // ・相場品区分
            // ・小数発注
            // ・店舗単価適用ﾌﾗｸﾞ
            // ・不定貫対象区分
            // ・伝票明細入力対象区分
            // ・業者削除予定日付
            //-------------------------------//
            $sql .= <<<PARTS
, WK_企業店舗食材.食材ID
, WK_企業店舗食材.食材ID枝番
, CASE WHEN M_企業食材.半製品区分 = 0 THEN WK_企業店舗食材.仕入先CD ELSE 0 END AS 仕入先CD
, WK_企業店舗食材.自動検品区分
, WK_企業店舗食材.取扱終了日_在庫
, WK_企業店舗食材.配送区分
, CASE WHEN WK_企業店舗食材.配送部門CD = WK_企業店舗食材.店舗CD THEN 0 ELSE WK_企業店舗食材.配送部門CD END AS 配送部門CD
, CASE WHEN WK_企業店舗食材.配送部門CD = WK_企業店舗食材.店舗CD THEN '' ELSE ISNULL(WK_配送.配送部門名称, '') END AS 配送部門名称
, WK_企業店舗食材.配送部門CD AS 発注配送部門CD
, M_業者企業食材.業者食材CD
, ISNULL(M_業者企業食材.業者食材名称, '') AS 業者食材名称
, ISNULL(M_業者企業食材.業者食材ｶﾅ名称, '') AS 業者食材ｶﾅ名称
PARTS;
            if ($existsList['M_業者企業食材_単価']) {
                //M_業者企業食材_単価があれば優先、無ければM_業者企業食材を使う
                $sql .= <<<PARTS
, ISNULL(CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.規格 ELSE M_業者企業食材_単価.規格 END, '') AS 規格
, ISNULL(CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.規格ｶﾅ名称 ELSE M_業者企業食材_単価.規格ｶﾅ名称 END, '') AS 規格ｶﾅ名称
, CASE WHEN M_企業食材.半製品区分 = 1
  THEN M_企業食材.半製品取扱開始日
  ELSE
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL
    THEN ISNULL(M_業者企業食材.取扱開始日, '0000/00/00')
    ELSE ISNULL(M_業者企業食材_単価.取扱開始日, '0000/00/00')
    END
  END AS 取扱開始日
, CASE WHEN M_企業食材.半製品区分 = 1
  THEN
    CASE WHEN WK_企業店舗食材.取扱終了日 < M_企業食材.半製品取扱終了日
    THEN WK_企業店舗食材.取扱終了日
    ELSE M_企業食材.半製品取扱終了日
    END
  ELSE
    CASE WHEN WK_企業店舗食材.取扱終了日 < ISNULL(CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.取扱終了日 ELSE M_業者企業食材_単価.取扱終了日 END, '9999/99/99')
    THEN WK_企業店舗食材.取扱終了日
    ELSE ISNULL(CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.取扱終了日 ELSE M_業者企業食材_単価.取扱終了日 END, '9999/99/99')
    END
  END AS 取扱終了日
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者本部旧売価 ELSE M_業者企業食材_単価.業者本部旧売価 END AS 業者本部旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者本部新売価 ELSE M_業者企業食材_単価.業者本部新売価 END AS 業者本部新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者店舗旧売価 ELSE M_業者企業食材_単価.業者店舗旧売価 END AS 業者店舗旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者店舗新売価 ELSE M_業者企業食材_単価.業者店舗新売価 END AS 業者店舗新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者前回本部旧売価 ELSE M_業者企業食材_単価.業者前回本部旧売価 END AS 業者前回本部旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者前回本部新売価 ELSE M_業者企業食材_単価.業者前回本部新売価 END AS 業者前回本部新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者前回店舗旧売価 ELSE M_業者企業食材_単価.業者前回店舗旧売価 END AS 業者前回店舗旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者前回店舗新売価 ELSE M_業者企業食材_単価.業者前回店舗新売価 END AS 業者前回店舗新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者店舗旧単価適用区分 ELSE M_業者企業食材_単価.業者店舗旧単価適用区分 END AS 業者店舗旧単価適用区分
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.業者店舗新単価適用区分 ELSE M_業者企業食材_単価.業者店舗新単価適用区分 END AS 業者店舗新単価適用区分
, ISNULL(CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.新単価開始日 ELSE M_業者企業食材_単価.新単価開始日 END, '9999/99/99') AS 新単価開始日
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.本部旧売価 ELSE M_業者企業食材_単価.本部旧売価 END AS 本部旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.本部新売価 ELSE M_業者企業食材_単価.本部新売価 END AS 本部新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL
  THEN
    CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
    THEN
        CASE M_業者企業食材.店舗旧単価適用区分
        WHEN 0 THEN ROUND(M_業者企業食材.本部旧売価*(1+M_業者企業食材.店舗旧売価/100)*100,0)/100
        WHEN 1 THEN M_業者企業食材.店舗旧売価+M_業者企業食材.本部旧売価
        ELSE M_業者企業食材.店舗旧売価
        END
    ELSE M_業者企業食材.本部旧売価
    END
  ELSE
    CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
    THEN
        CASE M_業者企業食材_単価.店舗旧単価適用区分
        WHEN 0 THEN ROUND(M_業者企業食材_単価.本部旧売価*(1+M_業者企業食材_単価.店舗旧売価/100)*100,0)/100
        WHEN 1 THEN M_業者企業食材_単価.店舗旧売価+M_業者企業食材_単価.本部旧売価
        ELSE M_業者企業食材_単価.店舗旧売価
        END
    ELSE M_業者企業食材_単価.本部旧売価
    END
  END AS 店舗旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN
    CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
    THEN
        CASE M_業者企業食材.店舗新単価適用区分
        WHEN 0 THEN ROUND(M_業者企業食材.本部新売価*(1+M_業者企業食材.店舗新売価/100)*100,0)/100
        WHEN 1 THEN M_業者企業食材.店舗新売価+M_業者企業食材.本部新売価
        ELSE M_業者企業食材.店舗新売価
        END
    ELSE M_業者企業食材.本部新売価
    END
  ELSE
    CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
    THEN
        CASE M_業者企業食材_単価.店舗新単価適用区分
        WHEN 0 THEN ROUND(M_業者企業食材_単価.本部新売価*(1+M_業者企業食材_単価.店舗新売価/100)*100,0)/100
        WHEN 1 THEN M_業者企業食材_単価.店舗新売価+M_業者企業食材_単価.本部新売価
        ELSE M_業者企業食材_単価.店舗新売価
        END
    ELSE M_業者企業食材_単価.本部新売価
    END
  END AS 店舗新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.店舗旧単価適用区分 ELSE M_業者企業食材_単価.店舗旧単価適用区分 END AS 店舗旧単価適用区分
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.店舗新単価適用区分 ELSE M_業者企業食材_単価.店舗新単価適用区分 END AS 店舗新単価適用区分
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.前回本部旧売価 ELSE M_業者企業食材_単価.前回本部旧売価 END AS 前回本部旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.前回本部新売価 ELSE M_業者企業食材_単価.前回本部新売価 END AS 前回本部新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.前回店舗旧売価 ELSE M_業者企業食材_単価.前回店舗旧売価 END AS 前回店舗旧売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.前回店舗新売価 ELSE M_業者企業食材_単価.前回店舗新売価 END AS 前回店舗新売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.発注入数 ELSE M_業者企業食材_単価.発注入数 END AS 発注入数
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.発注単位 ELSE M_業者企業食材_単価.発注単位 END AS 発注単位
PARTS;
            } else {
                //M_業者企業食材_単価なし
                $sql .= <<<PARTS
, ISNULL(M_業者企業食材.規格, '') AS 規格
, ISNULL(M_業者企業食材.規格ｶﾅ名称, '') AS 規格ｶﾅ名称
, CASE WHEN M_企業食材.半製品区分 = 1
  THEN M_企業食材.半製品取扱開始日
  ELSE ISNULL(M_業者企業食材.取扱開始日, '0000/00/00')
  END AS 取扱開始日
, CASE WHEN M_企業食材.半製品区分 = 1
  THEN
    CASE WHEN WK_企業店舗食材.取扱終了日 < M_企業食材.半製品取扱終了日
    THEN WK_企業店舗食材.取扱終了日
    ELSE M_企業食材.半製品取扱終了日
    END
  ELSE
    CASE WHEN WK_企業店舗食材.取扱終了日 < IsNull(M_業者企業食材.取扱終了日, '9999/99/99')
    THEN WK_企業店舗食材.取扱終了日
    ELSE ISNULL(M_業者企業食材.取扱終了日, '9999/99/99')
    END
  END AS 取扱終了日
, M_業者企業食材.業者本部旧売価
, M_業者企業食材.業者本部新売価
, M_業者企業食材.業者店舗旧売価
, M_業者企業食材.業者店舗新売価
, M_業者企業食材.業者前回本部旧売価
, M_業者企業食材.業者前回本部新売価
, M_業者企業食材.業者前回店舗旧売価
, M_業者企業食材.業者前回店舗新売価
, M_業者企業食材.業者店舗旧単価適用区分
, M_業者企業食材.業者店舗新単価適用区分
, ISNULL(M_業者企業食材.新単価開始日, '9999/99/99') AS 新単価開始日
, M_業者企業食材.本部旧売価
, M_業者企業食材.本部新売価
, CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
  THEN
    CASE M_業者企業食材.店舗旧単価適用区分
    WHEN 0 THEN ROUND(M_業者企業食材.本部旧売価*(1+M_業者企業食材.店舗旧売価/100)*100,0)/100
    WHEN 1 THEN M_業者企業食材.店舗旧売価+M_業者企業食材.本部旧売価
    ELSE M_業者企業食材.店舗旧売価
    END
  ELSE M_業者企業食材.本部旧売価
  END AS 店舗旧売価
, CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
  THEN
    CASE M_業者企業食材.店舗新単価適用区分
    WHEN 0 THEN ROUND(M_業者企業食材.本部新売価*(1+M_業者企業食材.店舗新売価/100)*100,0)/100
    WHEN 1 THEN M_業者企業食材.店舗新売価+M_業者企業食材.本部新売価
    ELSE M_業者企業食材.店舗新売価
    END
  ELSE M_業者企業食材.本部新売価
  END AS 店舗新売価
, M_業者企業食材.店舗旧単価適用区分
, M_業者企業食材.店舗新単価適用区分
, M_業者企業食材.前回本部旧売価
, M_業者企業食材.前回本部新売価
, M_業者企業食材.前回店舗旧売価
, M_業者企業食材.前回店舗新売価
, M_業者企業食材.発注入数
, M_業者企業食材.発注単位
PARTS;
            }
            $sql .= <<<PARTS
, M_業者企業食材.店舗旧売価 AS 元店舗旧売価
, M_業者企業食材.店舗新売価 AS 元店舗新売価
, M_業者企業食材.単価単位
, M_業者企業食材.消費税区分
, M_業者企業食材.消費税率区分
, M_業者企業食材.新消費税区分
, CASE WHEN ISNULL(M_業者企業食材.新消費税区分開始日, '') = ''
  THEN '9999/99/99'
  ELSE M_業者企業食材.新消費税区分開始日
  END AS 新消費税区分開始日
, M_業者企業食材.発注区分
, M_業者企業食材.諸口区分
, M_業者企業食材.相場品区分
, M_業者企業食材.小数発注
, CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0)
  THEN 1
  ELSE 0
  END AS 店舗単価適用ﾌﾗｸﾞ
, M_業者企業食材.不定貫対象区分
, M_業者企業食材.伝票明細入力対象区分
, ISNULL(M_業者企業食材.削除予定日付, '9999/99/99') AS 業者削除予定日付
PARTS;
            //-------------------------------//
            // 仕入先項目・ココマデ
            //-------------------------------//
        }

        if ($option['deliveryPatten']) {
            //-------------------------------//
            // 配送パターン項目
            // ・配送パターンCD
            // ・配送パターン名称
            //-------------------------------//
            if ($option['disableAddedDelivery']) {
                //仕入先配送：「M_業者企業食材.配送ﾊﾟﾀｰﾝCD」
                $deliveryPatternCode_shiiresaki = 'M_業者企業食材.配送ﾊﾟﾀｰﾝCD';
                $deliveryPatternName_shiiresaki = 'M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝ名称';
            } else {
                //仕入先配送：「TMP_食材_仕入先配送パターン.配送ﾊﾟﾀｰﾝCD」
                $deliveryPatternCode_shiiresaki = 'TMP_食材_仕入先配送パターン.配送ﾊﾟﾀｰﾝCD';
                $deliveryPatternName_shiiresaki = 'M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝ名称';
            }
            if ($existsList['TMP_食材_配送部門配送パターン']) {
                if ($option['disableAddedDelivery']) {
                    //配送部門配送：「WK_配送部門配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD」
                    $deliveryPatternCode_deliveryBumon = 'WK_配送部門配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD';
                    $deliveryPatternName_deliveryBumon = 'CASE WHEN WK_配送部門配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD = 0 THEN \'基本配送\' ELSE M_配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝ名称 END';
                } else {
                    //配送部門配送：「TMP_食材_配送部門配送パターン.配送ﾊﾟﾀｰﾝCD」
                    $deliveryPatternCode_deliveryBumon = 'TMP_食材_配送部門配送パターン.配送ﾊﾟﾀｰﾝCD';
                    $deliveryPatternName_deliveryBumon = 'TMP_食材_配送部門配送パターン.配送ﾊﾟﾀｰﾝ名称';
                }
            } else {
                //配送部門配送：「NULL」
                $deliveryPatternCode_deliveryBumon = 'NULL';
                $deliveryPatternName_deliveryBumon = 'NULL';
            }
            $sql .= <<<PARTS
, CASE WHEN (WK_企業店舗食材.配送区分 = 0 AND WK_企業店舗食材.配送部門CD = 0 OR (WK_企業店舗食材.店舗CD = WK_企業店舗食材.配送部門CD))
  THEN $deliveryPatternCode_shiiresaki
  ELSE $deliveryPatternCode_deliveryBumon
  END AS 配送ﾊﾟﾀｰﾝCD
, ISNULL(CASE WHEN (WK_企業店舗食材.配送区分 = 0 AND WK_企業店舗食材.配送部門CD = 0 OR (WK_企業店舗食材.店舗CD = WK_企業店舗食材.配送部門CD))
  THEN
    CASE WHEN $deliveryPatternCode_shiiresaki = 0
    THEN '基本配送'
    ELSE $deliveryPatternName_shiiresaki
    END
  ELSE $deliveryPatternName_deliveryBumon
  END, '') AS 配送ﾊﾟﾀｰﾝ名称
PARTS;
        }

        if ($option['baika']) {
            //-------------------------------//
            // 売価項目
            // ・本部売価
            // ・店舗売価
            // ・UP率
            // ・UP額
            // ・VM単価の使用判断
            // ・端数処理区分
            // ・端数桁数
            //-------------------------------//
            if ($existsList['M_業者企業食材_単価']) {
                if ($existsList['M_店舗仕入単価設定']) {
                    $tenpoOldBaika = $this->getSqlOfTenpoShiireTanka(
                        'M_業者企業食材.本部旧売価'
                        , 'CASE M_業者企業食材.店舗旧単価適用区分'
                        . ' WHEN 0 THEN ROUND(M_業者企業食材.本部旧売価*(1+M_業者企業食材.店舗旧売価/100)*100,0)/100'
                        . ' WHEN 1 THEN M_業者企業食材.店舗旧売価+M_業者企業食材.本部旧売価 ELSE M_業者企業食材.店舗旧売価'
                        . ' END'
                        , $existsList);
                    $tenpoOldBaika_Tanka = $this->getSqlOfTenpoShiireTanka(
                        'M_業者企業食材_単価.本部旧売価'
                        , 'CASE M_業者企業食材_単価.店舗旧単価適用区分'
                        . ' WHEN 0 THEN ROUND(M_業者企業食材_単価.本部旧売価*(1+M_業者企業食材_単価.店舗旧売価/100)*100,0)/100'
                        . ' WHEN 1 THEN M_業者企業食材_単価.店舗旧売価+M_業者企業食材_単価.本部旧売価 ELSE M_業者企業食材_単価.店舗旧売価'
                        . ' END'
                        , $existsList);
                    $tenpoNewBaika = $this->getSqlOfTenpoShiireTanka(
                        'M_業者企業食材.本部新売価'
                        , 'CASE M_業者企業食材.店舗新単価適用区分'
                        . ' WHEN 0 THEN ROUND(M_業者企業食材.本部新売価*(1+M_業者企業食材.店舗新売価/100)*100,0)/100'
                        . ' WHEN 1 THEN M_業者企業食材.店舗新売価+M_業者企業食材.本部新売価 ELSE M_業者企業食材.店舗新売価'
                        . ' END'
                        , $existsList);
                    $tenpoNewBaikaBaika_Tanka = $this->getSqlOfTenpoShiireTanka(
                        'M_業者企業食材_単価.本部新売価'
                        , 'CASE M_業者企業食材_単価.店舗新単価適用区分'
                        . ' WHEN 0 THEN ROUND(M_業者企業食材_単価.本部新売価*(1+M_業者企業食材_単価.店舗新売価/100)*100,0)/100'
                        . ' WHEN 1 THEN M_業者企業食材_単価.店舗新売価+M_業者企業食材_単価.本部新売価 ELSE M_業者企業食材_単価.店舗新売価'
                        . ' END'
                        , $existsList);

                    //M_業者企業食材_単価：あり ＆ M_店舗仕入単価設定：あり の場合の売価項目
                    $sql .= <<<PARTS
, CASE WHEN TMP_M_業者企業食材.開始日 = '0000/00/00'
  THEN
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.本部旧売価 ELSE M_業者企業食材_単価.本部旧売価 END
  ELSE
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.本部新売価 ELSE M_業者企業食材_単価.本部新売価 END
  END AS 本部売価
, CASE WHEN TMP_M_業者企業食材.開始日 = '0000/00/00'
  THEN
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN $tenpoOldBaika ELSE $tenpoOldBaika_Tanka END
  ELSE
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN $tenpoNewBaika ELSE $tenpoNewBaikaBaika_Tanka END
  END AS 店舗売価
PARTS;
                } else {
                    //M_業者企業食材_単価：あり ＆ M_店舗仕入単価設定：なし の場合の売価項目
                    $sql .= <<<PARTS
, CASE WHEN TMP_M_業者企業食材.開始日 = '0000/00/00'
  THEN
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.本部旧売価 ELSE M_業者企業食材_単価.本部旧売価 END
  ELSE
    CASE WHEN M_業者企業食材_単価.食材ID IS NULL THEN M_業者企業食材.本部新売価 ELSE M_業者企業食材_単価.本部新売価 END
  END AS 本部売価
, CASE WHEN M_業者企業食材_単価.食材ID IS NULL
  THEN
    CASE WHEN (M_店舗.FC区分 = 1 AND WK_企業店舗食材.配送部門CD = 0) OR (WK_配送.配送FC = 1 AND WK_企業店舗食材.配送部門CD <> 0)
    THEN
      CASE TMP_M_業者企業食材.店舗単価適用区分
      WHEN 0 THEN ROUND(TMP_M_業者企業食材.本部売価 * (1 + TMP_M_業者企業食材.店舗売価 / 100) * 100, 0) / 100
      WHEN 1 THEN TMP_M_業者企業食材.店舗売価 + TMP_M_業者企業食材.本部売価
      ELSE TMP_M_業者企業食材.店舗売価
      END
    ELSE TMP_M_業者企業食材.本部売価
    END
  ELSE
    CASE WHEN TMP_M_業者企業食材.開始日 = '0000/00/00'
    THEN
      CASE WHEN (M_店舗.FC区分 = 1 AND WK_企業店舗食材.配送部門CD = 0) OR (WK_配送.配送FC = 1 AND WK_企業店舗食材.配送部門CD <> 0)
      THEN
        CASE M_業者企業食材_単価.店舗旧単価適用区分
        WHEN 0 THEN ROUND(M_業者企業食材_単価.本部旧売価 * (1 + M_業者企業食材_単価.店舗旧売価 / 100) * 100, 0) / 100
        WHEN 1 THEN M_業者企業食材_単価.店舗旧売価 + M_業者企業食材_単価.本部旧売価
        ELSE M_業者企業食材_単価.店舗旧売価
        END
      ELSE M_業者企業食材_単価.本部旧売価
      END
    ELSE
      CASE WHEN (M_店舗.FC区分 = 1 AND WK_企業店舗食材.配送部門CD = 0) OR (WK_配送.配送FC = 1 AND WK_企業店舗食材.配送部門CD <> 0)
      THEN
        CASE M_業者企業食材_単価.店舗新単価適用区分
        WHEN 0 THEN ROUND(M_業者企業食材_単価.本部新売価 * (1 + M_業者企業食材_単価.店舗新売価 / 100) * 100, 0) / 100
        WHEN 1 THEN M_業者企業食材_単価.店舗新売価 + M_業者企業食材_単価.本部新売価
        ELSE M_業者企業食材_単価.店舗新売価
        END
      ELSE M_業者企業食材_単価.本部新売価
      END
    END
  END AS 店舗売価
PARTS;
                }
            } else {
                if ($existsList['M_店舗仕入単価設定']) {
                    $tenpoBaika = $this->getSqlOfTenpoShiireTanka(
                        'TMP_M_業者企業食材.本部売価'
                        , 'CASE TMP_M_業者企業食材.店舗単価適用区分 WHEN 0 THEN ROUND(TMP_M_業者企業食材.本部売価 * (1 + TMP_M_業者企業食材.店舗売価 / 100) * 100, 0) / 100 WHEN 1 THEN TMP_M_業者企業食材.店舗売価 + TMP_M_業者企業食材.本部売価 ELSE TMP_M_業者企業食材.店舗売価 END'
                        , $existsList);

                    //M_業者企業食材_単価：なし ＆ M_店舗仕入単価設定：あり の場合の売価項目
                    $sql .= <<<PARTS
, TMP_M_業者企業食材.本部売価
, $tenpoBaika AS 店舗売価
PARTS;
                } else {
                    //M_業者企業食材_単価：なし ＆ M_店舗仕入単価設定：なし の場合の売価項目
                    $sql .= <<<PARTS
, TMP_M_業者企業食材.本部売価
, CASE WHEN (M_店舗.FC区分 = 1 AND WK_企業店舗食材.配送部門CD = 0) OR (WK_配送.配送FC = 1 AND WK_企業店舗食材.配送部門CD <> 0)
  THEN
    CASE TMP_M_業者企業食材.店舗単価適用区分
    WHEN 0 THEN ROUND(TMP_M_業者企業食材.本部売価 * (1 + TMP_M_業者企業食材.店舗売価 / 100) * 100, 0) / 100
    WHEN 1 THEN TMP_M_業者企業食材.店舗売価 + TMP_M_業者企業食材.本部売価
    ELSE TMP_M_業者企業食材.店舗売価
    END
  ELSE TMP_M_業者企業食材.本部売価
  END AS 店舗売価
PARTS;
                }
            }
            if ($existsList['M_店舗仕入単価設定']) {
                $sql .= <<<PARTS
, VM_店舗仕入単価設定.UP率
, VM_店舗仕入単価設定.UP額
, CASE WHEN VM_店舗仕入単価設定.企業食材CD IS NULL THEN 0 ELSE 1 END AS VM単価の使用判断
PARTS;
            } else {
                $sql .= <<<PARTS
, 0 AS UP率
, 0 AS UP額
, 0 AS VM単価の使用判断
PARTS;
            }
            if ($existsList['M_店舗仕入単価端数設定']) {
                $sql .= <<<PARTS
, VM_店舗仕入単価端数設定.端数処理区分
, VM_店舗仕入単価端数設定.端数桁数
PARTS;
            } else {
                $sql .= <<<PARTS
, 2 AS 端数処理区分
, 3 AS 端数桁数
PARTS;
            }
            //-------------------------------//
            // 売価項目・ココマデ
            //-------------------------------//
        }

        if ($option['hacchuAmountLimit']) {
            //-------------------------------//
            // 発注量制限数項目
            // ・発注量制限数
            // ・週間発注量制限数
            //-------------------------------//
            if ($existsList['M_食材別発注制限設定']) {
                $sql .= <<<PARTS
, ISNULL(M_食材別発注制限設定.発注制限数,0) AS 発注量制限数
, ISNULL(M_食材別発注制限設定.週間発注制限数,0) AS 週間発注量制限数
PARTS;
            } else {
                $sql .= <<<PARTS
, 0 AS 発注量制限数
, 0 AS 週間発注量制限数
PARTS;
            }
        }

        if ($option['perTenpo']) {
            //-------------------------------//
            // 店舗毎単価項目
            // ・店舗毎単価使用区分
            // ・配送FC
            // ・適用開始日_店舗毎
            // ・適用終了日_店舗毎
            // ・業者適用開始日_店舗毎
            // ・業者適用終了日_店舗毎
            // ・業者新単価開始日_店舗毎
            // ・業者本部旧売価_店舗毎
            // ・業者本部新売価_店舗毎
            // ・業者店舗旧売価_店舗毎
            // ・業者店舗新売価_店舗毎
            // ・業者前回新単価開始日_店舗毎
            // ・業者前回本部旧売価_店舗毎
            // ・業者前回本部新売価_店舗毎
            // ・業者前回店舗旧売価_店舗毎
            // ・業者前回店舗新売価_店舗毎
            // ・業者店舗旧単価適用区分_店舗毎
            // ・業者店舗新単価適用区分_店舗毎
            // ・新単価開始日_店舗毎
            // ・本部旧売価_店舗毎
            // ・本部新売価_店舗毎
            // ・店舗旧売価_店舗毎
            // ・店舗新売価_店舗毎
            // ・店舗旧単価適用区分_店舗毎
            // ・店舗新単価適用区分_店舗毎
            // ・前回新単価開始日_店舗毎
            // ・前回本部旧売価_店舗毎
            // ・前回本部新売価_店舗毎
            // ・前回店舗旧売価_店舗毎
            // ・前回店舗新売価_店舗毎
            // ・食材ID_業者企業食材_単価
            // ・本部旧売価_業者企業食材_単価
            // ・本部新売価_業者企業食材_単価
            // ・店舗旧売価_業者企業食材_単価
            // ・店舗新売価_業者企業食材_単価
            // ・店舗旧単価適用区分_業者企業食材_単価
            // ・店舗新単価適用区分_業者企業食材_単価
            //-------------------------------//
            $sql .= <<<PARTS
, ISNULL(M_企業仕入先.店舗毎単価使用区分, 0) AS 店舗毎単価使用区分
, WK_配送.配送FC
, M_業者企業食材_店舗毎.適用開始日 AS 適用開始日_店舗毎
, M_業者企業食材_店舗毎.適用終了日 AS 適用終了日_店舗毎
, M_業者企業食材_店舗毎.業者適用開始日 AS 業者適用開始日_店舗毎
, M_業者企業食材_店舗毎.業者適用終了日 AS 業者適用終了日_店舗毎
, M_業者企業食材_店舗毎.業者新単価開始日 AS 業者新単価開始日_店舗毎
, M_業者企業食材_店舗毎.業者本部旧売価 AS 業者本部旧売価_店舗毎
, M_業者企業食材_店舗毎.業者本部新売価 AS 業者本部新売価_店舗毎
, M_業者企業食材_店舗毎.業者店舗旧売価 AS 業者店舗旧売価_店舗毎
, M_業者企業食材_店舗毎.業者店舗新売価 AS 業者店舗新売価_店舗毎
, M_業者企業食材_店舗毎.業者前回新単価開始日 AS 業者前回新単価開始日_店舗毎
, M_業者企業食材_店舗毎.業者前回本部旧売価 AS 業者前回本部旧売価_店舗毎
, M_業者企業食材_店舗毎.業者前回本部新売価 AS 業者前回本部新売価_店舗毎
, M_業者企業食材_店舗毎.業者前回店舗旧売価 AS 業者前回店舗旧売価_店舗毎
, M_業者企業食材_店舗毎.業者前回店舗新売価 AS 業者前回店舗新売価_店舗毎
, M_業者企業食材_店舗毎.業者店舗旧単価適用区分 AS 業者店舗旧単価適用区分_店舗毎
, M_業者企業食材_店舗毎.業者店舗新単価適用区分 AS 業者店舗新単価適用区分_店舗毎
, M_業者企業食材_店舗毎.新単価開始日 AS 新単価開始日_店舗毎
, M_業者企業食材_店舗毎.本部旧売価 AS 本部旧売価_店舗毎
, M_業者企業食材_店舗毎.本部新売価 AS 本部新売価_店舗毎
, M_業者企業食材_店舗毎.店舗旧売価 AS 店舗旧売価_店舗毎
, M_業者企業食材_店舗毎.店舗新売価 AS 店舗新売価_店舗毎
, M_業者企業食材_店舗毎.店舗旧単価適用区分 AS 店舗旧単価適用区分_店舗毎
, M_業者企業食材_店舗毎.店舗新単価適用区分 AS 店舗新単価適用区分_店舗毎
, M_業者企業食材_店舗毎.前回新単価開始日 AS 前回新単価開始日_店舗毎
, M_業者企業食材_店舗毎.前回本部旧売価 AS 前回本部旧売価_店舗毎
, M_業者企業食材_店舗毎.前回本部新売価 AS 前回本部新売価_店舗毎
, M_業者企業食材_店舗毎.前回店舗旧売価 AS 前回店舗旧売価_店舗毎
, M_業者企業食材_店舗毎.前回店舗新売価 AS 前回店舗新売価_店舗毎

PARTS;
            if ($existsList['M_業者企業食材_単価']) {
                $sql .= <<<PARTS
, M_業者企業食材_単価.食材ID AS 食材ID_業者企業食材_単価
, M_業者企業食材_単価.本部旧売価 AS 本部旧売価_業者企業食材_単価
, M_業者企業食材_単価.本部新売価 AS 本部新売価_業者企業食材_単価
, M_業者企業食材_単価.店舗旧売価 AS 店舗旧売価_業者企業食材_単価
, M_業者企業食材_単価.店舗新売価 AS 店舗新売価_業者企業食材_単価
, M_業者企業食材_単価.店舗旧単価適用区分 AS 店舗旧単価適用区分_業者企業食材_単価
, M_業者企業食材_単価.店舗新単価適用区分 AS 店舗新単価適用区分_業者企業食材_単価
PARTS;
            }
        }

        //-------------------------------//
        // FROM句
        // ・「WK_企業店舗食材」サブクエリ
        // ・「M_企業」
        // ・「M_店舗」
        // ・「M_企業食材」
        // ・「M_業者企業食材」
        // ・「M_業者企業食材_単価」（※使用されている場合）
        // ・「WK_配送」サブクエリ
        // ※以下は、配送パターン項目取得の場合
        // ・「TMP_食材_配送部門配送パターン」（※使用されている場合）
        // ・「TMP_食材_仕入先配送パターン」（※disableAddedDeliveryでない場合）
        // ・「M_仕入先配送ﾊﾟﾀｰﾝ」
        // ※以下は、売価項目取得の場合
        // ・[TMP_食材_売価] AS 「TMP_M_業者企業食材」
        // ・「VM_店舗仕入単価設定」（※[M_店舗仕入単価設定]が使用されている場合）
        // ・「VM_店舗仕入単価端数設定」（※[M_店舗仕入単価端数設定]が使用されている場合）
        // ※以下は、発注量制限数項目の場合
        // ・「M_食材別発注制限設定」（※使用されている場合）
        //-------------------------------//

        //・「WK_企業店舗食材」サブクエリ
        $sql .= ' FROM (' . $this->getSqlOfWorkKigyoTenpoShokuzai($existsList) . ') AS WK_企業店舗食材 ';

        //・「M_企業」・「M_店舗」・「M_企業食材」「M_業者企業食材」・「M_業者企業食材_単価」・「WK_配送」サブクエリ
        $sql .= <<<PARTS
 INNER JOIN
       M_企業 WITH (NOLOCK)
    ON WK_企業店舗食材.企業CD = M_企業.企業CD
 INNER JOIN
       M_店舗 WITH (NOLOCK)
    ON WK_企業店舗食材.企業CD = M_店舗.企業CD
   AND WK_企業店舗食材.店舗CD = M_店舗.店舗CD
 INNER JOIN
       M_企業食材 WITH (NOLOCK)
    ON WK_企業店舗食材.企業CD = M_企業食材.企業CD
   AND WK_企業店舗食材.企業食材CD = M_企業食材.企業食材CD
 LEFT JOIN
      M_業者企業食材 WITH (NOLOCK)
   ON WK_企業店舗食材.食材ID = M_業者企業食材.食材ID
PARTS;
        if (!$existsList['食材中間テーブル使用']) {
            $sql .= <<<PARTS
  AND WK_企業店舗食材.企業CD   = M_業者企業食材.企業CD
  AND WK_企業店舗食材.仕入先CD = M_業者企業食材.業者CD
PARTS;
        }
        if ($existsList['M_業者企業食材_単価']) {
            $sql .= <<<PARTS
 LEFT JOIN
      M_業者企業食材_単価 WITH (NOLOCK)
   ON WK_企業店舗食材.食材ID = M_業者企業食材_単価.食材ID
  AND WK_企業店舗食材.食材ID枝番 = M_業者企業食材_単価.食材ID枝番
PARTS;
        }
        if ($existsList['M_店舗_配送店舗']) {
            $sql .= <<<PARTS
 LEFT JOIN
 (SELECT 企業CD
       , 店舗CD
       , FC区分 配送FC
       , 店舗名称 AS 配送部門名称
    FROM M_店舗 WITH (NOLOCK)
   WHERE 店舗区分=2
 ) AS WK_配送
   ON WK_企業店舗食材.企業CD = WK_配送.企業CD
  AND WK_企業店舗食材.配送部門CD = WK_配送.店舗CD
PARTS;
        } else {
            $sql .= <<<PARTS
 LEFT JOIN
 (SELECT NULL AS 企業CD
       , NULL AS 店舗CD
       , NULL AS 配送FC
       , NULL AS 配送部門名称
 ) AS WK_配送
   ON WK_企業店舗食材.企業CD = WK_配送.企業CD
  AND WK_企業店舗食材.配送部門CD = WK_配送.店舗CD
PARTS;
        }


        if ($option['deliveryPatten']) {
            //※配送パターン項目取得の場合
            //・「TMP_食材_配送部門配送パターン」・「TMP_食材_仕入先配送パターン」・「M_仕入先配送ﾊﾟﾀｰﾝ」
            if ($existsList['TMP_食材_配送部門配送パターン']) {
                if ($option['disableAddedDelivery']) {
                    $sql .= <<<PARTS
 LEFT JOIN
 (SELECT 企業CD
       , 企業食材CD
       , 配送部門CD
       , 本部配送ﾊﾟﾀｰﾝCD AS 配送ﾊﾟﾀｰﾝCD
    FROM M_企業食材 WITH(NOLOCK)
   WHERE M_企業食材.配送区分 = 1 OR M_企業食材.配送部門CD <> 0
 ) AS WK_配送部門配送ﾊﾟﾀｰﾝ
   ON WK_配送部門配送ﾊﾟﾀｰﾝ.企業CD = WK_企業店舗食材.企業CD
  AND WK_配送部門配送ﾊﾟﾀｰﾝ.企業食材CD = WK_企業店舗食材.企業食材CD
  AND (WK_企業店舗食材.配送区分 = 1 OR WK_企業店舗食材.配送部門CD <> 0)
  AND WK_企業店舗食材.配送部門CD <> WK_企業店舗食材.店舗CD
 LEFT JOIN
      M_配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
   ON M_配送ﾊﾟﾀｰﾝ.企業CD = WK_配送部門配送ﾊﾟﾀｰﾝ.企業CD
  AND M_配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD = WK_配送部門配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD
PARTS;
                } else {
                    $sql .= <<<PARTS
 LEFT JOIN
      TMP_食材_配送部門配送パターン WITH (NOLOCK)
   ON TMP_食材_配送部門配送パターン.企業CD = WK_企業店舗食材.企業CD
  AND TMP_食材_配送部門配送パターン.企業食材CD = WK_企業店舗食材.企業食材CD
  AND (WK_企業店舗食材.配送区分 = 1 OR WK_企業店舗食材.配送部門CD <> 0)
  AND WK_企業店舗食材.配送部門CD <> WK_企業店舗食材.店舗CD
PARTS;
                }
            }
            if ($option['disableAddedDelivery']) {
                //TMP_食材_仕入先配送パターンに代わってM_業者企業食材.配送ﾊﾟﾀｰﾝCD
                $sql .= <<<PARTS
 LEFT JOIN
      M_仕入先配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
   ON M_仕入先配送ﾊﾟﾀｰﾝ.企業CD = WK_企業店舗食材.企業CD
  AND M_仕入先配送ﾊﾟﾀｰﾝ.仕入先CD = WK_企業店舗食材.仕入先CD
  AND M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD = M_業者企業食材.配送ﾊﾟﾀｰﾝCD
PARTS;
            } else {
                $sql .= <<<PARTS
 LEFT JOIN
      TMP_食材_仕入先配送パターン WITH (NOLOCK)
   ON TMP_食材_仕入先配送パターン.食材ID = WK_企業店舗食材.食材ID
  AND ((WK_企業店舗食材.配送区分 = 0 AND WK_企業店舗食材.配送部門CD = 0) OR (WK_企業店舗食材.店舗CD = WK_企業店舗食材.配送部門CD))
  AND TMP_食材_仕入先配送パターン.食材ID <> 0
 LEFT JOIN
      M_仕入先配送ﾊﾟﾀｰﾝ WITH(NOLOCK)
   ON M_仕入先配送ﾊﾟﾀｰﾝ.企業CD = WK_企業店舗食材.企業CD
  AND M_仕入先配送ﾊﾟﾀｰﾝ.仕入先CD = WK_企業店舗食材.仕入先CD
  AND M_仕入先配送ﾊﾟﾀｰﾝ.配送ﾊﾟﾀｰﾝCD = TMP_食材_仕入先配送パターン.配送ﾊﾟﾀｰﾝCD
PARTS;
            }
        }

        if ($option['baika']) {
            //※売価項目取得の場合
            //・「TMP_M_業者企業食材」・「VM_店舗仕入単価設定」・「VM_店舗仕入単価端数設定」
            if ($existsList['食材中間テーブル使用']) {
                $sql .= <<<PARTS
 LEFT JOIN
      TMP_食材_売価 AS TMP_M_業者企業食材 WITH (NOLOCK)
   ON WK_企業店舗食材.食材ID = TMP_M_業者企業食材.食材ID
  AND WK_企業店舗食材.開始日 < TMP_M_業者企業食材.終了日
  AND WK_企業店舗食材.終了日 > TMP_M_業者企業食材.開始日
PARTS;
            } else {
                $sql .= <<<PARTS
 LEFT JOIN (
      SELECT M_業者企業食材.企業CD
            ,M_店舗仕入先選択.店舗CD
            ,M_業者企業食材.食材ID
            ,'0000/00/00' AS 開始日
            ,M_業者企業食材.新単価開始日 AS 終了日
            ,M_業者企業食材.本部旧売価 AS 本部売価
            ,M_業者企業食材.店舗旧単価適用区分 AS 店舗単価適用区分
            ,M_業者企業食材.店舗旧売価 AS 店舗売価
        FROM M_業者企業食材 WITH(NOLOCK)
       INNER JOIN M_店舗仕入先選択 WITH(NOLOCK)
          ON  M_業者企業食材.企業CD = M_店舗仕入先選択.企業CD
         AND M_業者企業食材.業者CD = M_店舗仕入先選択.仕入先CD
       UNION ALL
      SELECT M_業者企業食材.企業CD
            ,M_店舗仕入先選択.店舗CD
            ,M_業者企業食材.食材ID
            ,M_業者企業食材.新単価開始日 AS 開始日
            ,'9999/99/99' AS 終了日
            ,M_業者企業食材.本部新売価 AS 本部売価
            ,M_業者企業食材.店舗新単価適用区分 AS 店舗単価適用区分
            ,M_業者企業食材.店舗新売価 AS 店舗売価
        FROM M_業者企業食材 WITH(NOLOCK)
       INNER JOIN M_店舗仕入先選択 WITH(NOLOCK)
          ON  M_業者企業食材.企業CD = M_店舗仕入先選択.企業CD
         AND M_業者企業食材.業者CD = M_店舗仕入先選択.仕入先CD
       WHERE IsNull(M_業者企業食材.新単価開始日, '9999/99/99') <> '9999/99/99'
    ) AS TMP_M_業者企業食材
   ON WK_企業店舗食材.企業CD = TMP_M_業者企業食材.企業CD
  AND WK_企業店舗食材.食材ID = TMP_M_業者企業食材.食材ID
  AND CASE WHEN WK_企業店舗食材.配送部門CD <> 0 THEN WK_企業店舗食材.配送部門CD
           ELSE WK_企業店舗食材.店舗CD
      END = TMP_M_業者企業食材.店舗CD
  AND WK_企業店舗食材.開始日 < TMP_M_業者企業食材.終了日
  AND WK_企業店舗食材.終了日 > TMP_M_業者企業食材.開始日
PARTS;
            }
            if ($existsList['M_店舗仕入単価設定']) {
                $sql .= <<<PARTS
 LEFT JOIN
      VM_店舗仕入単価設定 WITH (NOLOCK)
   ON WK_企業店舗食材.企業CD = VM_店舗仕入単価設定.企業CD
  AND WK_企業店舗食材.店舗CD = VM_店舗仕入単価設定.店舗CD
  AND WK_企業店舗食材.仕入先CD = VM_店舗仕入単価設定.仕入先CD
  AND WK_企業店舗食材.企業食材CD = VM_店舗仕入単価設定.企業食材CD
  AND WK_企業店舗食材.開始日 < VM_店舗仕入単価設定.終了日
  AND WK_企業店舗食材.終了日 > VM_店舗仕入単価設定.開始日
PARTS;
            }

            if ($existsList['M_店舗仕入単価端数設定']) {
                $sql .= <<<PARTS
 LEFT JOIN
      VM_店舗仕入単価端数設定 WITH (NOLOCK)
   ON WK_企業店舗食材.企業CD = VM_店舗仕入単価端数設定.企業CD
  AND WK_企業店舗食材.店舗CD = VM_店舗仕入単価端数設定.店舗CD
PARTS;
            }
        }

        if ($existsList['M_食材別発注制限設定']) {
            //※発注量制限数項目の場合
            //・「M_食材別発注制限設定」
            $sql .= <<<PARTS
 LEFT JOIN
      M_食材別発注制限設定 WITH(NOLOCK)
   ON M_食材別発注制限設定.企業CD = WK_企業店舗食材.企業CD
  AND M_食材別発注制限設定.企業食材CD = WK_企業店舗食材.企業食材CD
  AND M_食材別発注制限設定.業態CD = 0
  AND M_食材別発注制限設定.店舗CD = WK_企業店舗食材.店舗CD
PARTS;
        }

        if ($option['perTenpo']) {
            $sql .= <<<PARTS
 LEFT JOIN
       M_企業仕入先 WITH(NOLOCK)
    ON M_企業仕入先.企業CD = WK_企業店舗食材.企業CD
   AND M_企業仕入先.仕入先CD = WK_企業店舗食材.仕入先CD
 LEFT JOIN
       M_業者企業食材_店舗毎 WITH(NOLOCK)
    ON M_業者企業食材_店舗毎.食材ID = M_業者企業食材.食材ID
   AND M_業者企業食材_店舗毎.店舗CD = WK_企業店舗食材.店舗CD
PARTS;
        }

        if (!$existsList['食材中間テーブル使用']) {
            $sql .= <<<PARTS
 WHERE ((M_企業食材.半製品区分 = 0 AND M_業者企業食材.食材ID IS NOT NULL)
        OR  M_企業食材.半製品区分 = 1)
   AND NOT EXISTS (
       SELECT * FROM M_使用食材選択 WITH(NOLOCK)
        WHERE M_使用食材選択.区分       = 0
          AND M_使用食材選択.企業CD     = WK_企業店舗食材.企業CD
          AND M_使用食材選択.KeyCD      = M_店舗.業態CD
          AND M_使用食材選択.企業食材CD = WK_企業店舗食材.企業食材CD
   )
   AND NOT EXISTS (
       SELECT * FROM M_使用食材選択 WITH(NOLOCK)
        WHERE M_使用食材選択.区分       = 1
          AND M_使用食材選択.企業CD     = WK_企業店舗食材.企業CD
          AND M_使用食材選択.KeyCD      = WK_企業店舗食材.店舗CD
          AND M_使用食材選択.企業食材CD = WK_企業店舗食材.企業食材CD
   )
PARTS;
        }

        return $sql;
    }

    /**
     * getHonbuBaikdPerTenpoByCode()の$existsList省略用関数
     *
     * @param string $kigyoCode       企業CD
     * @param string $tenpoCode       店舗CD
     * @param string $queryName       サブクエリの別名。省略時は'店舗使用食材'
     * @param string $dateColumnName  基準日の参照項目名。省略時は'[基準日].[基準日]'。
     *                                具体的な日付値がある場合、呼び出し側で以下のようなJOINを追加する。
     *                                CROSS JOIN (SELECT 日付値 AS 基準日) AS 基準日
     * @return string 店舗別の本部単価を求めるSQL文字列
     * @throws AspitDatabaseArgumentException
     */
    protected function getHonbuBaikaPerTenpoByCode(string $kigyoCode, string $tenpoCode, string $queryName = '店舗使用食材', string $dateColumnName = '[基準日].[基準日]'): string
    {
        $option = [
            'kigyo'                => true,
            'shiiresaki'           => true,
            'deliveryPatten'       => false,
            'baika'                => true,
            'hacchuAmountLimit'    => false,
            'perTenpo'             => true,
            'disableAddedDelivery' => false,
        ];

        if ($kigyoCode > 0 && $tenpoCode > 0) {
            //各テーブルのレコード有無などの情報を取得する（企業CD・店舗CD指定あり）
            $existsList = $this->selectRecordExistsList_useTempTable($kigyoCode, $tenpoCode, $option);
        } else {
            //各テーブルのレコード有無などの情報を取得する（店舗CD、または企業CD指定なし）
            $existsList = $this->selectRecordExistsList_notUseTempTable($kigyoCode, $option);
        }

        return $this->getHonbuBaikaPerTenpo($existsList, $queryName, $dateColumnName);
    }

    /**
     * 店舗別の本部単価を求めるSQL文字列を生成して返却する
     *
     * @param array  $existsList      各テーブルのレコード有無情報
     * @param string $queryName       サブクエリの別名。省略時は'店舗使用食材'
     * @param string $dateColumnName  基準日の参照項目名。省略時は'[基準日].[基準日]'。
     *                                具体的な日付値がある場合、呼び出し側で以下のようなJOINを追加する。
     *                                CROSS JOIN (SELECT 日付値 AS 基準日) AS 基準日
     * @return string 店舗別の本部単価を求めるSQL文字列
     * @throws AspitDatabaseArgumentException
     */
    protected function getHonbuBaikaPerTenpo(array $existsList, string $queryName = '店舗使用食材', string $dateColumnName = '[基準日].[基準日]'): string
    {
        if (!array_key_exists('M_業者企業食材_単価', $existsList) ||
            !array_key_exists('M_店舗仕入単価設定', $existsList) ||
            !array_key_exists('M_店舗仕入単価端数設定', $existsList)) {
            throw new AspitDatabaseArgumentException('existsListに必須キーがありません');
        }

        if (preg_match('/^\'?[0-9]{4}\/[0-9]{2}\/[0-9]{2}\'?$/', $dateColumnName)) {
            throw new AspitDatabaseArgumentException('dateColumnNameに日付値を直接渡してはいけません');
        }

        if ($existsList['M_業者企業食材_単価']) {
            //M_業者企業食材_単価：あり の場合の売価項目
            $sql = <<<PARTS
 CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
 THEN
   CASE WHEN $queryName.食材ID_業者企業食材_単価 IS NULL THEN $queryName.本部新売価_店舗毎
   ELSE $queryName.本部新売価_業者企業食材_単価 END
 ELSE
   CASE WHEN $queryName.食材ID_業者企業食材_単価 IS NULL THEN $queryName.本部旧売価_店舗毎
   ELSE $queryName.本部旧売価_業者企業食材_単価 END
 END
PARTS;
        } else {
            $sql = <<<PARTS
 CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
 THEN $queryName.本部新売価_店舗毎
 ELSE $queryName.本部旧売価_店舗毎
 END
PARTS;
        }
        return $sql;
    }

    /**
     * getTenpoBaikdPerTenpoByCode()の$existsList省略用関数
     *
     * @param string $kigyoCode       企業CD
     * @param string $tenpoCode       店舗CD
     * @param string $queryName       サブクエリの別名。省略時は'店舗使用食材'
     * @param string $dateColumnName  基準日の項目名。省略時は'[基準日].[基準日]'。
     *                                具体的な日付値がある場合、呼び出し側で以下のようなJOINを追加する。
     *                                CROSS JOIN (SELECT 日付値 AS 基準日) AS 基準日
     * @return string 店舗別の店舗単価を求めるSQL文字列
     * @throws AspitDatabaseArgumentException
     */
    protected function getTenpoBaikaPerTenpoByCode(string $kigyoCode, string $tenpoCode, string $queryName = '店舗使用食材', string $dateColumnName = '[基準日].[基準日]'): string
    {
        $option = [
            'kigyo'                => true,
            'shiiresaki'           => true,
            'deliveryPatten'       => false,
            'baika'                => true,
            'hacchuAmountLimit'    => false,
            'perTenpo'             => true,
            'disableAddedDelivery' => false,
        ];

        if ($kigyoCode > 0 && $tenpoCode > 0) {
            //各テーブルのレコード有無などの情報を取得する（企業CD・店舗CD指定あり）
            $existsList = $this->selectRecordExistsList_useTempTable($kigyoCode, $tenpoCode, $option);
        } else {
            //各テーブルのレコード有無などの情報を取得する（店舗CD、または企業CD指定なし）
            $existsList = $this->selectRecordExistsList_notUseTempTable($kigyoCode, $option);
        }

        return $this->getTenpoBaikaPerTenpo($existsList, $queryName, $dateColumnName);
    }

    /**
     * 店舗別の店舗単価を求めるSQL文字列を生成して返却する
     *
     * @param array  $existsList      各テーブルのレコード有無情報
     * @param string $queryName       サブクエリの別名。省略時は'店舗使用食材'
     * @param string $dateColumnName  基準日の参照項目名。省略時は'[基準日].[基準日]'。
     *                                具体的な日付値がある場合、呼び出し側で以下のようなJOINを追加する。
     *                                CROSS JOIN (SELECT 日付値 AS 基準日) AS 基準日
     * @return string 店舗別の店舗単価を求めるSQL文字列
     * @throws AspitDatabaseArgumentException
     */
    protected function getTenpoBaikaPerTenpo(array $existsList, string $queryName = '店舗使用食材', string $dateColumnName = '[基準日].[基準日]'): string
    {
        if (!array_key_exists('M_業者企業食材_単価', $existsList) ||
            !array_key_exists('M_店舗仕入単価設定', $existsList) ||
            !array_key_exists('M_店舗仕入単価端数設定', $existsList)) {
            throw new AspitDatabaseArgumentException('existsListに必須キーがありません');
        }

        if (preg_match('/^\'?[0-9]{4}\/[0-9]{2}\/[0-9]{2}\'?$/', $dateColumnName)) {
            throw new AspitDatabaseArgumentException('dateColumnNameに日付値を直接渡してはいけません');
        }

        if ($existsList['M_業者企業食材_単価']) {
            if ($existsList['M_店舗仕入単価設定']) {
                $tenpoOldBaika = $this->getSqlOfTenpoShiireTankaPerTanka(
                    "$queryName.本部旧売価_店舗毎"
                    , "CASE $queryName.店舗旧単価適用区分_店舗毎"
                    . " WHEN 0 THEN ROUND($queryName.本部旧売価_店舗毎*(1+$queryName.店舗旧売価_店舗毎/100)*100,0)/100"
                    . " WHEN 1 THEN $queryName.店舗旧売価_店舗毎+$queryName.本部旧売価_店舗毎 ELSE $queryName.店舗旧売価_店舗毎"
                    . " END"
                    , $existsList
                    , $queryName);
                $tenpoOldBaika_Tanka = $this->getSqlOfTenpoShiireTankaPerTanka(
                    "$queryName.本部旧売価_業者企業食材_単価"
                    , "CASE $queryName.店舗旧単価適用区分_業者企業食材_単価"
                    . " WHEN 0 THEN ROUND($queryName.本部旧売価_業者企業食材_単価*(1+$queryName.店舗旧売価/100)*100,0)/100"
                    . " WHEN 1 THEN $queryName.店舗旧売価_業者企業食材_単価+$queryName.本部旧売価_業者企業食材_単価 ELSE $queryName.店舗旧売価_業者企業食材_単価"
                    . " END"
                    , $existsList
                    , $queryName);
                $tenpoNewBaika = $this->getSqlOfTenpoShiireTankaPerTanka(
                    "$queryName.本部新売価_店舗毎"
                    , "CASE $queryName.店舗新単価適用区分_店舗毎"
                    . " WHEN 0 THEN ROUND($queryName.本部新売価_店舗毎*(1+$queryName.店舗新売価_店舗毎/100)*100,0)/100"
                    . " WHEN 1 THEN $queryName.店舗新売価_店舗毎+$queryName.本部新売価_店舗毎 ELSE $queryName.店舗新売価_店舗毎"
                    . " END"
                    , $existsList
                    , $queryName);
                $tenpoNewBaikaBaika_Tanka = $this->getSqlOfTenpoShiireTankaPerTanka(
                    "$queryName.本部新売価_業者企業食材_単価"
                    , "CASE $queryName.店舗新単価適用区分_業者企業食材_単価"
                    . " WHEN 0 THEN ROUND($queryName.本部新売価_業者企業食材_単価*(1+$queryName.店舗新売価_業者企業食材_単価/100)*100,0)/100"
                    . " WHEN 1 THEN $queryName.店舗新売価_業者企業食材_単価+$queryName.本部新売価_業者企業食材_単価 ELSE $queryName.店舗新売価_業者企業食材_単価"
                    . " END"
                    , $existsList
                    , $queryName);

                //M_業者企業食材_単価：あり ＆ M_店舗仕入単価設定：あり の場合の売価項目
                $sql = <<<PARTS
 CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
 THEN
   CASE WHEN $queryName.食材ID_業者企業食材_単価 IS NULL THEN $tenpoNewBaika
   ELSE $tenpoNewBaikaBaika_Tanka
   END
 ELSE
   CASE WHEN $queryName.食材ID_業者企業食材_単価 IS NULL THEN $tenpoOldBaika
   ELSE $tenpoOldBaika_Tanka
   END
 END
PARTS;
            } else {
                //M_業者企業食材_単価：あり ＆ M_店舗仕入単価設定：なし の場合の売価項目
                $sql = <<<PARTS
 CASE WHEN $queryName.食材ID_業者企業食材_単価 IS NULL
 THEN
   CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
   THEN
     CASE WHEN ($queryName.FC区分 = 1 AND $queryName.配送部門CD = 0) OR ($queryName.配送FC = 1 AND $queryName.配送部門CD <> 0)
     THEN
       CASE $queryName.店舗新単価適用区分_店舗毎
       WHEN 0 THEN ROUND($queryName.本部新売価_店舗毎 * (1 + $queryName.店舗新売価_店舗毎 / 100) * 100, 0) / 100
       WHEN 1 THEN $queryName.店舗新売価_店舗毎 + $queryName.本部新売価_店舗毎
       ELSE $queryName.店舗新売価_店舗毎
       END
     ELSE $queryName.本部新売価_店舗毎
     END
   ELSE
     CASE WHEN ($queryName.FC区分 = 1 AND $queryName.配送部門CD = 0) OR ($queryName.配送FC = 1 AND $queryName.配送部門CD <> 0)
     THEN
       CASE $queryName.店舗旧単価適用区分_店舗毎
       WHEN 0 THEN ROUND($queryName.本部旧売価_店舗毎 * (1 + $queryName.店舗旧売価_店舗毎 / 100) * 100, 0) / 100
       WHEN 1 THEN $queryName.店舗旧売価_店舗毎 + $queryName.本部旧売価_店舗毎
       ELSE $queryName.店舗旧売価_店舗毎
       END
     ELSE $queryName.本部旧売価_店舗毎
     END
   END
 ELSE
   CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
   THEN
     CASE WHEN ($queryName.FC区分 = 1 AND $queryName.配送部門CD = 0) OR ($queryName.配送FC = 1 AND $queryName.配送部門CD <> 0)
     THEN
       CASE $queryName.店舗新単価適用区分_業者企業食材_単価
       WHEN 0 THEN ROUND($queryName.本部新売価_業者企業食材_単価 * (1 + $queryName.店舗新売価_業者企業食材_単価 / 100) * 100, 0) / 100
       WHEN 1 THEN $queryName.店舗新売価_業者企業食材_単価 + $queryName.本部新売価_業者企業食材_単価
       ELSE $queryName.店舗新売価_業者企業食材_単価
       END
     ELSE $queryName.本部新売価_業者企業食材_単価
     END
   ELSE
     CASE WHEN ($queryName.FC区分 = 1 AND $queryName.配送部門CD = 0) OR ($queryName.配送FC = 1 AND $queryName.配送部門CD <> 0)
     THEN
       CASE $queryName.店舗旧単価適用区分_業者企業食材_単価
       WHEN 0 THEN ROUND($queryName.本部旧売価_業者企業食材_単価 * (1 + $queryName.店舗旧売価_業者企業食材_単価 / 100) * 100, 0) / 100
       WHEN 1 THEN $queryName.店舗旧売価_業者企業食材_単価 + $queryName.本部旧売価_業者企業食材_単価
       ELSE $queryName.店舗旧売価_業者企業食材_単価
       END
     ELSE $queryName.本部旧売価_業者企業食材_単価
     END
   END
 END
PARTS;
            }
        } else {
            if ($existsList['M_店舗仕入単価設定']) {
                $tenpoBaika = $this->getSqlOfTenpoShiireTankaPerTanka(
                    "CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName THEN $queryName.本部新売価_店舗毎 ELSE $queryName.本部旧売価_店舗毎 END"
                    , "CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
                      THEN
                        CASE $queryName.店舗新単価適用区分_店舗毎
                        WHEN 0 THEN ROUND($queryName.本部新売価_店舗毎 * (1 + $queryName.店舗新売価_店舗毎 / 100) * 100, 0) / 100
                        WHEN 1 THEN $queryName.店舗新売価_店舗毎 + $queryName.本部新売価_店舗毎 ELSE $queryName.店舗新売価_店舗毎
                        END
                      ELSE
                        CASE $queryName.店舗旧単価適用区分_店舗毎
                        WHEN 0 THEN ROUND($queryName.本部旧売価_店舗毎 * (1 + $queryName.店舗旧売価_店舗毎 / 100) * 100, 0) / 100
                        WHEN 1 THEN $queryName.店舗旧売価_店舗毎 + $queryName.本部旧売価_店舗毎 ELSE $queryName.店舗旧売価_店舗毎
                        END
                      END"
                    , $existsList
                    , $queryName);

                //M_業者企業食材_単価：なし ＆ M_店舗仕入単価設定：あり の場合の売価項目
                $sql = <<<PARTS
 $tenpoBaika
PARTS;
            } else {
                //M_業者企業食材_単価：なし ＆ M_店舗仕入単価設定：なし の場合の売価項目
                $sql = <<<PARTS
 CASE WHEN ($queryName.FC区分 = 1 AND $queryName.配送部門CD = 0) OR ($queryName.配送FC = 1 AND $queryName.配送部門CD <> 0)
 THEN
   CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
   THEN
     CASE $queryName.店舗新単価適用区分_店舗毎
     WHEN 0 THEN ROUND($queryName.本部新売価_店舗毎 * (1 + $queryName.店舗新売価_店舗毎 / 100) * 100, 0) / 100
     WHEN 1 THEN $queryName.店舗新売価_店舗毎 + $queryName.本部新売価_店舗毎
     ELSE $queryName.店舗新売価_店舗毎
     END
   ELSE
     CASE $queryName.店舗旧単価適用区分_店舗毎
     WHEN 0 THEN ROUND($queryName.本部旧売価_店舗毎 * (1 + $queryName.店舗旧売価_店舗毎 / 100) * 100, 0) / 100
     WHEN 1 THEN $queryName.店舗旧売価_店舗毎 + $queryName.本部旧売価_店舗毎
     ELSE $queryName.店舗旧売価_店舗毎
     END
   END
 ELSE
   CASE WHEN $queryName.新単価開始日_店舗毎 <= $dateColumnName
   THEN $queryName.本部新売価_店舗毎
   ELSE $queryName.本部旧売価_店舗毎
   END
 END
PARTS;
            }
        }
        return $sql;
    }

    /**
     * $existsListの取得処理
     * getTenpoBaikaPerTenpo()の呼び出し側で使うことを想定
     * @param string $kigyoCode
     * @param string $tenpoCode
     * @param array  $option
     * @return true[]
     */
    protected function getExistsList(string $kigyoCode, string $tenpoCode, array $option): array
    {
        $option += [
            'kigyo'                => false,
            'shiiresaki'           => false,
            'deliveryPatten'       => false,
            'baika'                => false,
            'hacchuAmountLimit'    => false,
            'perTenpo'             => false,
            'disableAddedDelivery' => false,
        ];

        if ($kigyoCode > 0 && $tenpoCode > 0) {
            return $this->selectRecordExistsList_useTempTable($kigyoCode, $tenpoCode, $option);
        } else {
            return $this->selectRecordExistsList_notUseTempTable($kigyoCode, $option);
        }
    }

    /**
     * WK_企業店舗食材 サブクエリを生成する。
     *
     * @param array $existsList 各テーブルのレコード有無などの情報。
     * @return string $sql WK_企業店舗食材のサブクエリ
     */
    private function getSqlOfWorkKigyoTenpoShokuzai(array $existsList): string
    {
        if ($existsList['食材中間テーブル使用']) {
            return $this->getSqlOfWorkKigyoTenpoShokuzai_useTempTable($existsList);
        } else {
            return $this->getSqlOfWorkKigyoTenpoShokuzai_noUseTempTable($existsList);
        }
    }

    /**
     * 中間テーブルを使用する WK_企業店舗食材 サブクエリを生成する
     *
     * @param array $existsList 各テーブルのレコード有無などの情報。
     * @return string $sql WK_企業店舗食材のサブクエリ
     */
    private function getSqlOfWorkKigyoTenpoShokuzai_useTempTable(array $existsList): string
    {
        if ($existsList['M_店舗別食材終了日設定']) {
            if ($existsList['M_業態別食材終了日設定']) {
                $useEndDate = $this->getMinVarchar3('M_店舗別食材終了日設定.取扱終了日_発注仕入', 'M_業態別食材終了日設定.取扱終了日_発注仕入', 'WK_食材単価.取引終了日', "'9999/99/99'");
                $useEndDate_zaiko = $this->getMinVarchar2('M_店舗別食材終了日設定.取扱終了日_在庫', 'M_業態別食材終了日設定.取扱終了日_在庫', "'9999/99/99'");
            } else {
                $useEndDate = $this->getMinVarchar2('M_店舗別食材終了日設定.取扱終了日_発注仕入', 'WK_食材単価.取引終了日', "'9999/99/99'");
                $useEndDate_zaiko = "ISNULL(M_店舗別食材終了日設定.取扱終了日_在庫, '9999/99/99')";
            }
        } else {
            if ($existsList['M_業態別食材終了日設定']) {
                $useEndDate = $this->getMinVarchar2('M_業態別食材終了日設定.取扱終了日_発注仕入', 'WK_食材単価.取引終了日', "'9999/99/99'");
                $useEndDate_zaiko = "ISNULL(M_業態別食材終了日設定.取扱終了日_在庫, '9999/99/99')";
            } else {
                $useEndDate = "ISNULL(WK_食材単価.取引終了日, '9999/99/99')";
                $useEndDate_zaiko = "'9999/99/99'";
            }
        }
        $sql = <<<PARTS
SELECT WK_食材単価.企業CD
      ,WK_食材単価.店舗CD
      ,WK_食材単価.業態CD
      ,WK_食材単価.企業食材CD
      ,WK_食材単価.開始日
      ,WK_食材単価.終了日
      ,WK_食材単価.食材ID
      ,WK_食材単価.食材ID枝番
      ,WK_食材単価.仕入先CD
      ,WK_食材単価.自動検品区分
      ,$useEndDate AS 取扱終了日
      ,$useEndDate_zaiko AS 取扱終了日_在庫
      ,WK_食材単価.配送区分
      ,WK_食材単価.配送部門CD
  FROM TMP_食材_店舗使用食材 WK_食材単価 WITH (NOLOCK)
PARTS;
        if ($existsList['M_店舗別食材終了日設定']) {
            $sql .= <<<PARTS
       LEFT JOIN
            M_店舗別食材終了日設定 WITH (NOLOCK)
         ON M_店舗別食材終了日設定.企業CD = WK_食材単価.企業CD
        AND M_店舗別食材終了日設定.店舗CD = WK_食材単価.店舗CD
        AND M_店舗別食材終了日設定.企業食材CD = WK_食材単価.企業食材CD
PARTS;
        }
        if ($existsList['M_業態別食材終了日設定']) {
            $sql .= <<<PARTS
       LEFT JOIN
            M_業態別食材終了日設定 WITH (NOLOCK)
         ON M_業態別食材終了日設定.企業CD = WK_食材単価.企業CD
        AND M_業態別食材終了日設定.業態CD = WK_食材単価.業態CD
        AND M_業態別食材終了日設定.企業食材CD = WK_食材単価.企業食材CD
PARTS;
        }
        return $sql;
    }

    /**
     * 中間テーブルを使用しない WK_企業店舗食材 サブクエリを生成する
     *
     * @param array $existsList 各テーブルのレコード有無などの情報。
     * @return string $sql WK_企業店舗食材のサブクエリ
     */
    private function getSqlOfWorkKigyoTenpoShokuzai_noUseTempTable(array $existsList): string
    {
        //（取扱終了日・取扱終了日_在庫のSQL片を変数取得）
        if ($existsList['M_店舗別食材終了日設定']) {
            if ($existsList['M_業態別食材終了日設定']) {
                $useEndDate = $this->getMinVarchar3('M_店舗別食材終了日設定.取扱終了日_発注仕入', 'M_業態別食材終了日設定.取扱終了日_発注仕入', 'M_店舗仕入先選択.取引終了日', "'9999/99/99'");
                $useEndDate_zaiko = $this->getMinVarchar2('M_店舗別食材終了日設定.取扱終了日_在庫', 'M_業態別食材終了日設定.取扱終了日_在庫', "'9999/99/99'");
            } else {
                $useEndDate = $this->getMinVarchar2('M_店舗別食材終了日設定.取扱終了日_発注仕入', 'M_店舗仕入先選択.取引終了日', "'9999/99/99'");
                $useEndDate_zaiko = "ISNULL(M_店舗別食材終了日設定.取扱終了日_在庫, '9999/99/99')";
            }
        } else {
            if ($existsList['M_業態別食材終了日設定']) {
                $useEndDate = $this->getMinVarchar2('M_業態別食材終了日設定.取扱終了日_発注仕入', 'M_店舗仕入先選択.取引終了日', "'9999/99/99'");
                $useEndDate_zaiko = "ISNULL(M_業態別食材終了日設定.取扱終了日_在庫, '9999/99/99')";
            } else {
                $useEndDate = "ISNULL(M_店舗仕入先選択.取引終了日, '9999/99/99')";
                $useEndDate_zaiko = "'9999/99/99'";
            }
        }
        $sql = <<<PARTS
SELECT WK_食材単価.企業CD
      ,WK_食材単価.店舗CD
      ,WK_食材単価.業態CD
      ,WK_食材単価.企業食材CD
      ,WK_食材単価.開始日
      ,WK_食材単価.終了日
      ,WK_食材単価.食材ID
      ,WK_食材単価.食材ID枝番
      ,ISNULL(M_店舗仕入先選択.仕入先CD, 0) AS 仕入先CD
      ,ISNULL(M_店舗仕入先選択.自動検品区分, 0) AS 自動検品区分
      ,$useEndDate AS 取扱終了日
      ,$useEndDate_zaiko AS 取扱終了日_在庫
      ,WK_食材単価.配送区分
PARTS;
        if ($existsList['M_配送店舗設定']) {
            $sql .= <<<PARTS
      ,CASE WHEN WK_食材単価.配送区分 = 1
            THEN ISNULL(M_配送店舗設定.配送部門CD, 0)
            ELSE WK_食材単価.配送部門CD
       END AS 配送部門CD
PARTS;
        } else {
            $sql .= <<<PARTS
      ,CASE WHEN WK_食材単価.配送区分 = 1
            THEN 0
            ELSE WK_食材単価.配送部門CD
       END AS 配送部門CD
PARTS;
        }
        $sql .= ' FROM (' . $this->getSqlOfWorkShokuzaiTanka($existsList) . ') WK_食材単価 ';
        if ($existsList['M_配送店舗設定']) {
            $sql .= <<<PARTS
       LEFT JOIN
            M_配送店舗設定 WITH(NOLOCK)
         ON M_配送店舗設定.企業CD = WK_食材単価.企業CD
        AND M_配送店舗設定.店舗CD = WK_食材単価.店舗CD
PARTS;
        }
        $sql .= <<<PARTS
       LEFT JOIN
            M_店舗仕入先選択 WITH(NOLOCK)
         ON M_店舗仕入先選択.企業CD = WK_食材単価.企業CD
        AND M_店舗仕入先選択.店舗CD = CASE
PARTS;
        if ($existsList['M_配送店舗設定']) {
            $sql .= ' WHEN WK_食材単価.配送区分 = 1 AND ISNULL(M_配送店舗設定.配送部門CD, 0) <> 0 THEN M_配送店舗設定.配送部門CD';
        }
        $sql .= <<<PARTS
                 WHEN WK_食材単価.配送区分 <> 1 AND WK_食材単価.配送部門CD <> 0 THEN WK_食材単価.配送部門CD
                 ELSE WK_食材単価.店舗CD
            END
        AND M_店舗仕入先選択.仕入先CD = CASE WHEN WK_食材単価.食材ID = 0
                                             THEN 0
                                             ELSE M_店舗仕入先選択.仕入先CD
                                        END
PARTS;
        if ($existsList['M_店舗別食材終了日設定']) {
            $sql .= <<<PARTS
       LEFT JOIN
            M_店舗別食材終了日設定 WITH (NOLOCK)
         ON M_店舗別食材終了日設定.企業CD = WK_食材単価.企業CD
        AND M_店舗別食材終了日設定.店舗CD = WK_食材単価.店舗CD
        AND M_店舗別食材終了日設定.企業食材CD = WK_食材単価.企業食材CD
PARTS;
        }
        if ($existsList['M_業態別食材終了日設定']) {
            $sql .= <<<PARTS
       LEFT JOIN
            M_業態別食材終了日設定 WITH (NOLOCK)
         ON M_業態別食材終了日設定.企業CD = WK_食材単価.企業CD
        AND M_業態別食材終了日設定.業態CD = WK_食材単価.業態CD
        AND M_業態別食材終了日設定.企業食材CD = WK_食材単価.企業食材CD
PARTS;
        }
        $sql .= <<<PARTS
      WHERE WK_食材単価.食材ID = 0
         OR (WK_食材単価.食材ID <> 0 AND M_店舗仕入先選択.企業CD IS NOT NULL)
PARTS;
        return $sql;
    }

    /**
     * 店舗仕入単価を求めるSQLを生成して返却する。
     *
     * getTenpoUsableShokuzaiSubQuery()からの呼び出しのみ想定。
     *
     * @param string $honbuTankaSql 本部単価のSQL片。
     * @param string $tenpoTankaSql 店舗単価のSQL片。
     * @param array  $existsList    各テーブルのレコード有無などの情報。'M_店舗仕入単価端数設定'のみを参照。
     * @return string 店舗仕入単価を求めるSQL
     */
    private function getSqlOfTenpoShiireTanka(string $honbuTankaSql, string $tenpoTankaSql, array $existsList): string
    {
        //店舗単価適用フラグを表すSQL片
        $tenpoTankaFlagSql = 'CASE WHEN (M_店舗.FC区分=1 AND WK_企業店舗食材.配送部門CD=0) OR (WK_配送.配送FC=1 AND WK_企業店舗食材.配送部門CD<>0) THEN 1 ELSE 0 END';
        //UP率・UP額
        $upRate = 'VM_店舗仕入単価設定.UP率';
        $upMoney = 'VM_店舗仕入単価設定.UP額';
        if ($existsList['M_店舗仕入単価端数設定']) {
            //端数桁数(1:1円 2:小数第1位 3:小数第2位)・端数処理方法(1:切捨て 2:四捨五入 3:切り上げ) ※calculateHasuByDigit()とは違う
            $digit = 'VM_店舗仕入単価端数設定.端数桁数';
            $method = 'VM_店舗仕入単価端数設定.端数処理区分';
            return <<<PARTS
CASE WHEN $tenpoTankaFlagSql = 0
THEN
  $honbuTankaSql
WHEN ($upRate IS NULL AND $upMoney IS NULL)
THEN
  $tenpoTankaSql
ELSE
  CASE ISNULL($method, 2)
  WHEN 1
  THEN
    CASE ISNULL($digit, 3)
    WHEN 1 THEN FLOOR((($honbuTankaSql * $upRate) + $upMoney))
    WHEN 2 THEN FLOOR((($honbuTankaSql * $upRate) + $upMoney)*10)/10
    ELSE FLOOR((($honbuTankaSql * $upRate) + $upMoney)*100)/100
    END
  WHEN 2
  THEN
    CASE ISNULL($digit, 3)
    WHEN 1 THEN ROUND((($honbuTankaSql * $upRate) + $upMoney), 0)
    WHEN 2 THEN ROUND((($honbuTankaSql * $upRate) + $upMoney)*10, 0)/10
    ELSE ROUND((($honbuTankaSql * $upRate) + $upMoney)*100, 0)/100
    END
  ELSE
    CASE ISNULL($digit, 3)
    WHEN 1 THEN CEILING((($honbuTankaSql * $upRate) + $upMoney))
    WHEN 2 THEN CEILING((($honbuTankaSql * $upRate) + $upMoney)*10)/10
    ELSE CEILING((($honbuTankaSql * $upRate) + $upMoney)*100)/100
    END
  END
END
PARTS;
        } else {
            //端数桁数は3(小数第2位)固定・端数処理方法は(2:四捨五入)固定
            return <<<PARTS
CASE WHEN $tenpoTankaFlagSql = 0
THEN
  $honbuTankaSql
WHEN ($upRate IS NULL AND $upMoney IS NULL)
THEN
  $tenpoTankaSql
ELSE
  ROUND((($honbuTankaSql * $upRate) + $upMoney)*100, 0)/100
END
PARTS;
        }
    }

    /**
     * 店舗仕入単価を求めるSQLを生成して返却する。（店舗毎単価項目用）
     *
     * getTenpoBaikaPerTenpo()からの呼び出しのみ想定。
     *
     * @param string $honbuTankaSql 本部単価のSQL片。
     * @param string $tenpoTankaSql 店舗単価のSQL片。
     * @param array  $existsList    各テーブルのレコード有無などの情報。'M_店舗仕入単価端数設定'のみを参照。
     * @param string $queryName     サブクエリの別名。省略時は'店舗使用食材'
     * @return string 店舗仕入単価を求めるSQL
     */
    private function getSqlOfTenpoShiireTankaPerTanka(string $honbuTankaSql, string $tenpoTankaSql, array $existsList, string $queryName = '店舗使用食材'): string
    {
        //店舗単価適用フラグを表すSQL片
        $tenpoTankaFlagSql = "CASE WHEN ($queryName.FC区分=1 AND $queryName.配送部門CD=0) OR ($queryName.配送FC=1 AND $queryName.配送部門CD<>0) THEN 1 ELSE 0 END";
        //UP率・UP額
        $upRate = "$queryName.UP率";
        $upMoney = "$queryName.UP額";
        if ($existsList['M_店舗仕入単価端数設定']) {
            //端数桁数(1:1円 2:小数第1位 3:小数第2位)・端数処理方法(1:切捨て 2:四捨五入 3:切り上げ) ※calculateHasuByDigit()とは違う
            $digit = "$queryName.端数桁数";
            $method = "$queryName.端数処理区分";
            return <<<PARTS
CASE WHEN $tenpoTankaFlagSql = 0
THEN
  $honbuTankaSql
WHEN ($upRate IS NULL AND $upMoney IS NULL)
THEN
  $tenpoTankaSql
ELSE
  CASE ISNULL($method, 2)
  WHEN 1
  THEN
    CASE ISNULL($digit, 3)
    WHEN 1 THEN FLOOR((($honbuTankaSql * $upRate) + $upMoney))
    WHEN 2 THEN FLOOR((($honbuTankaSql * $upRate) + $upMoney)*10)/10
    ELSE FLOOR((($honbuTankaSql * $upRate) + $upMoney)*100)/100
    END
  WHEN 2
  THEN
    CASE ISNULL($digit, 3)
    WHEN 1 THEN ROUND((($honbuTankaSql * $upRate) + $upMoney), 0)
    WHEN 2 THEN ROUND((($honbuTankaSql * $upRate) + $upMoney)*10, 0)/10
    ELSE ROUND((($honbuTankaSql * $upRate) + $upMoney)*100, 0)/100
    END
  ELSE
    CASE ISNULL($digit, 3)
    WHEN 1 THEN CEILING((($honbuTankaSql * $upRate) + $upMoney))
    WHEN 2 THEN CEILING((($honbuTankaSql * $upRate) + $upMoney)*10)/10
    ELSE CEILING((($honbuTankaSql * $upRate) + $upMoney)*100)/100
    END
  END
END
PARTS;
        } else {
            //端数桁数は3(小数第2位)固定・端数処理方法は(2:四捨五入)固定
            return <<<PARTS
CASE WHEN $tenpoTankaFlagSql = 0
THEN
  $honbuTankaSql
WHEN ($upRate IS NULL AND $upMoney IS NULL)
THEN
  $tenpoTankaSql
ELSE
  ROUND((($honbuTankaSql * $upRate) + $upMoney)*100, 0)/100
END
PARTS;
        }
    }

    /**
     * 引数の中で最も早い小さい値を取得するSQL部分文字列の取得（３引数版）
     *
     * @param string $varchar1 SQL項目名
     * @param string $varchar2 SQL項目名
     * @param string $varchar3 SQL項目名
     * @param string $default  NULL時のデフォルト値（例："'9999/99/99'"）
     * @return string SQL部分文字列
     * @noinspection PhpSameParameterValueInspection
     */
    private function getMinVarchar3(string $varchar1, string $varchar2, string $varchar3, string $default): string
    {
        return 'CASE WHEN ISNULL(' . $varchar1 . ', ' . $default . ') < ISNULL(' . $varchar2 . ', ' . $default . ') AND ISNULL(' . $varchar1 . ', ' . $default . ') < ISNULL(' . $varchar3 . ', ' . $default . ')'
            . ' THEN ISNULL(' . $varchar1 . ', ' . $default . ')'
            . ' WHEN ISNULL(' . $varchar2 . ', ' . $default . ') < ISNULL(' . $varchar3 . ', ' . $default . ')'
            . ' THEN ISNULL(' . $varchar2 . ', ' . $default . ')'
            . ' ELSE ISNULL(' . $varchar3 . ', ' . $default . ')'
            . ' END';
    }

    /**
     * 引数の中で最も早い小さい値を取得するSQL部分文字列の取得（２引数版）
     *
     * @param string $varchar1 SQL項目名
     * @param string $varchar2 SQL項目名
     * @param string $default  NULL時のデフォルト値（例："'9999/99/99'"）
     * @return string SQL部分文字列
     * @noinspection PhpSameParameterValueInspection
     */
    private function getMinVarchar2(string $varchar1, string $varchar2, string $default): string
    {
        return 'CASE WHEN ISNULL(' . $varchar1 . ', ' . $default . ') < ISNULL(' . $varchar2 . ', ' . $default . ')'
            . ' THEN ISNULL(' . $varchar1 . ', ' . $default . ')'
            . ' ELSE ISNULL(' . $varchar2 . ', ' . $default . ')'
            . ' END';
    }


    /**
     * 各テーブルのレコード有無などの情報を取得する（企業CD・店舗CD指定あり）
     *
     * @param string $kigyoCode     企業CD。
     * @param string $tenpoCode     店舗CD。
     * @param array  $option        オプション項目。取得項目のグループを指定する。
     *                              [
     *                              'kigyo'                => 企業項目の取得時はtrue,
     *                              'shiiresaki'           => 仕入先項目の取得時はtrue,
     *                              'deliveryPatten'       => 配送パターン項目の取得時はtrue,
     *                              'baika'                => 売価項目の取得時はtrue,
     *                              'hacchuAmountLimit'    => 発注量制限数項目の取得時はtrue
     *                              'disableAddedDelivery' => 追加配送パターンを参照しない場合はtrue
     *                              ]
     * @return array 各テーブルのレコード有無などの情報
     */
    private function selectRecordExistsList_useTempTable(string $kigyoCode, string $tenpoCode, array $option): array
    {
        //デフォルト（参照不要とみなされない限りはFalseにしない）
        $defaultExistsList = [
            '食材中間テーブル使用'          => true,
            '食材中間テーブル生成'          => true,
            'TMP_食材_配送部門配送パターン' => true,
            'M_店舗別食材終了日設定'        => true,
            'M_業態別食材終了日設定'        => true,
            'M_店舗仕入単価設定'            => true,
            'M_店舗仕入単価端数設定'        => true,
            'M_業者企業食材_単価'           => true,
            'M_店舗_配送店舗'               => true,
            'M_食材別発注制限設定'          => true,
        ];
        try {
            //業態CD、地区CDを取得
            $sql = 'SELECT [業態CD],[地区CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            //１行の全項目取得用
            try {
                $row = $stmt->selectFirstRow();
                $gyotaiCode = $row['業態CD'];
                $chikuCode = $row['地区CD'];
            } catch (AspitNoRecordException $e) {
                $this->logger->error(sprintf('店舗マスタ取得結果無し：企業CD=%s, 店舗CD=%s', $kigyoCode, $tenpoCode), $e);
                //店舗マスタ取得結果なし時は無視してデフォルトを返す。
                return $defaultExistsList;
            }

            //SQL構築
            $sql = <<<SQL
SELECT
  1 AS 食材中間テーブル使用
, (SELECT 生成ﾌﾗｸﾞ FROM M_食材中間テーブル生成管理 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_01 AND 店舗CD = :tenpoCode_01) AS 食材中間テーブル生成
, CASE WHEN EXISTS (SELECT * FROM TMP_食材_配送部門配送パターン WITH (NOLOCK) WHERE 企業CD = :kigyoCode_02)
  THEN 1
  ELSE 0
  END AS TMP_食材_配送部門配送パターン
, CASE WHEN EXISTS (SELECT * FROM M_店舗別食材終了日設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_03 AND 店舗CD = :tenpoCode_03)
  THEN 1
  ELSE 0
  END AS M_店舗別食材終了日設定
, CASE WHEN EXISTS (SELECT * FROM M_業態別食材終了日設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_04 AND 業態CD = :gyotaiCode_04)
  THEN 1
  ELSE 0
  END AS M_業態別食材終了日設定
, CASE WHEN EXISTS (SELECT * FROM M_店舗仕入単価設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_05)
  THEN 1
  ELSE 0
  END AS M_店舗仕入単価設定
, CASE WHEN EXISTS (SELECT * FROM M_店舗仕入単価端数設定 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_06)
  THEN 1
  ELSE 0
  END AS M_店舗仕入単価端数設定
, CASE WHEN EXISTS (SELECT * FROM M_食材地区単価一覧 WITH(NOLOCK) WHERE 企業CD = :kigyoCode_07 AND 地区CD = :chikuCode_07 AND 食材ID枝番 > 0)
         OR EXISTS (SELECT * FROM M_食材店舗単価一覧 WITH(NOLOCK) WHERE 企業CD = :kigyoCode_08 AND 店舗CD = :tenpoCode_08 AND 食材ID枝番 > 0)
  THEN 1
  ELSE 0
  END AS M_業者企業食材_単価
, CASE WHEN EXISTS (SELECT * FROM M_店舗 WITH (NOLOCK) WHERE 企業CD = :kigyoCode_09 AND 店舗区分 = 2)
  THEN 1
  ELSE 0
  END AS M_店舗_配送店舗
SQL;
            if ($option['hacchuAmountLimit']) {
                $sql .= <<<PARTS
, CASE WHEN EXISTS
  (SELECT * FROM M_食材別発注制限設定 WITH (NOLOCK)
   WHERE 企業CD = :kigyoCode_10
     AND 業態CD = 0
     AND 店舗CD = :tenpoCode_10
     AND 店舗CD <> 0
     AND EXISTS (SELECT * FROM M_発注ｺﾝﾄﾛｰﾙ WITH(NOLOCK) WHERE 企業CD = M_食材別発注制限設定.企業CD AND 発注入力制限機能 = 1)
  )
  THEN 1
  ELSE 0
  END AS M_食材別発注制限設定
PARTS;
            } else {
                $sql .= ',0 AS M_食材別発注制限設定';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_01', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_02', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_03', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_04', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_05', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_06', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_07', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_08', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_09', $kigyoCode);
            $stmt->bindIntValue('tenpoCode_01', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_03', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_08', $tenpoCode);
            $stmt->bindIntValue('gyotaiCode_04', $gyotaiCode);
            $stmt->bindIntValue('chikuCode_07', $chikuCode);
            if ($option['hacchuAmountLimit']) {
                $stmt->bindIntValue('kigyoCode_10', $kigyoCode);
                $stmt->bindIntValue('tenpoCode_10', $tenpoCode);
            }

            //１行の全項目取得用
            return $stmt->selectFirstRow();
        } catch (AspitException $e) {
            //エラー時は無視してデフォルトを返す。
            return $defaultExistsList;
        }
    }

    /**
     * 各テーブルのレコード有無などの情報を取得する（店舗CD、または企業CD指定なし）
     *
     * @param string $kigyoCode     企業CD。
     * @param array  $option        オプション項目。取得項目のグループを指定する。
     *                              [
     *                              'kigyo'                => 企業項目の取得時はtrue,
     *                              'shiiresaki'           => 仕入先項目の取得時はtrue,
     *                              'deliveryPatten'       => 配送パターン項目の取得時はtrue,
     *                              'baika'                => 売価項目の取得時はtrue,
     *                              'hacchuAmountLimit'    => 発注量制限数項目の取得時はtrue
     *                              'disableAddedDelivery' => 追加配送パターンを参照しない場合はtrue
     *                              ]
     * @return array 各テーブルのレコード有無などの情報
     */
    private function selectRecordExistsList_notUseTempTable(string $kigyoCode, array $option): array
    {
        //デフォルト（参照不要とみなされない限りはFalseにしない）
        $defaultExistsList = [
            '食材中間テーブル使用'    => false,
            '新食材'                  => true,
            'M_食材地区単価'          => true,
            'M_食材店舗単価'          => true,
            'M_配送店舗設定'          => true,
            'M_店舗別食材終了日設定'  => true,
            'M_業態別食材終了日設定'  => true,
            'M_使用食材選択_業態'     => true,
            'M_使用食材選択_店舗'     => true,
            'M_店舗仕入単価設定'      => true,
            'M_店舗仕入単価端数設定'  => true,
            'M_業者企業食材_単価'     => true,
            'M_食材別発注制限設定'    => true,
            'M_店舗_配送店舗'         => true,
            'M_企業食材_配送設定'     => true,
            'M_配送部門追加配送ﾊﾟﾀｰﾝ' => true,
            'M_仕入先追加配送ﾊﾟﾀｰﾝ'   => true,
        ];
        //指定企業数
        $kigyoCount = count(explode(',', $kigyoCode));

        //レコード有無判定用の企業CDを取得
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU || $aspitSession->workUserType() === UserType::TENPO) {
            if (!$kigyoCode) {
                //本部 or 店舗ログオン時、企業CDが指定されていなければログオン企業CDを使用
                $kigyoCode = $aspitSession->workComCode();
            }
        } else {
            if ($kigyoCount >= 10) {
                //企業指定数が10以上の場合は指定なしと見なす
                $kigyoCode = '0';
            }
        }
        if (!($kigyoCode > 0)) {
            //企業CD指定なしの場合はデフォルトを返す
            return $defaultExistsList;
        }
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
  0 AS 食材中間テーブル使用
, CASE WHEN EXISTS (SELECT * FROM [M_企業食材] WITH(NOLOCK) WHERE [M_企業食材].[企業CD] = [M_企業].[企業CD] AND 新食材ID > 0)
  THEN 1
  ELSE 0
  END AS 新食材
, CASE WHEN EXISTS (SELECT * FROM [M_食材地区単価] WITH(NOLOCK) WHERE [M_食材地区単価].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_食材地区単価
, CASE WHEN EXISTS (SELECT * FROM [M_食材店舗単価] WITH(NOLOCK) WHERE [M_食材店舗単価].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_食材店舗単価
, CASE WHEN EXISTS (SELECT * FROM [M_配送店舗設定] WITH(NOLOCK) WHERE [M_配送店舗設定].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_配送店舗設定
, CASE WHEN EXISTS (SELECT * FROM [M_店舗別食材終了日設定] WITH(NOLOCK) WHERE [M_店舗別食材終了日設定].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_店舗別食材終了日設定
, CASE WHEN EXISTS (SELECT * FROM [M_業態別食材終了日設定] WITH(NOLOCK) WHERE [M_業態別食材終了日設定].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_業態別食材終了日設定
, CASE WHEN EXISTS (SELECT * FROM [M_使用食材選択] WITH(NOLOCK) WHERE [M_使用食材選択].[企業CD] = [M_企業].[企業CD] AND [区分] = 0)
  THEN 1
  ELSE 0
  END AS M_使用食材選択_業態
, CASE WHEN EXISTS (SELECT * FROM [M_使用食材選択] WITH(NOLOCK) WHERE [M_使用食材選択].[企業CD] = [M_企業].[企業CD] AND [区分] = 1)
  THEN 1
  ELSE 0
  END AS M_使用食材選択_店舗
, CASE WHEN EXISTS (SELECT * FROM [M_店舗仕入単価設定] WITH(NOLOCK) WHERE [M_店舗仕入単価設定].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_店舗仕入単価設定
, CASE WHEN EXISTS (SELECT * FROM [M_店舗仕入単価端数設定] WITH(NOLOCK) WHERE [M_店舗仕入単価端数設定].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_店舗仕入単価端数設定
, CASE WHEN EXISTS (SELECT * FROM [M_食材地区単価一覧] WITH(NOLOCK) WHERE [M_食材地区単価一覧].[企業CD] = [M_企業].[企業CD] AND [食材ID枝番] > 0)
         OR EXISTS (SELECT * FROM [M_食材店舗単価一覧] WITH(NOLOCK) WHERE [M_食材店舗単価一覧].[企業CD] = [M_企業].[企業CD] AND [食材ID枝番] > 0)
  THEN 1
  ELSE 0
  END AS M_業者企業食材_単価
, 0 AS M_食材別発注制限設定
, CASE WHEN EXISTS (SELECT * FROM [M_店舗] WITH(NOLOCK) WHERE [M_店舗].[企業CD] = [M_企業].[企業CD] AND [店舗区分] = 2)
  THEN 1
  ELSE 0
  END AS M_店舗_配送店舗
, CASE WHEN EXISTS (SELECT * FROM [M_企業食材] WITH(NOLOCK) WHERE [M_企業食材].[企業CD] = [M_企業].[企業CD] AND ([配送区分] = 1 OR [配送部門CD] <> 0))
  THEN 1
  ELSE 0
  END AS M_企業食材_配送設定
, CASE WHEN EXISTS (SELECT * FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK) WHERE [M_配送部門追加配送ﾊﾟﾀｰﾝ].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_配送部門追加配送ﾊﾟﾀｰﾝ
, CASE WHEN EXISTS (SELECT * FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] WITH(NOLOCK) WHERE [M_仕入先追加配送ﾊﾟﾀｰﾝ].[企業CD] = [M_企業].[企業CD])
  THEN 1
  ELSE 0
  END AS M_仕入先追加配送ﾊﾟﾀｰﾝ
 FROM [M_企業] WITH(NOLOCK)
WHERE [M_企業].[企業CD] = :kigyoCode
SQL;
            if ($option['hacchuAmountLimit']) {
                $search = ', 0 AS M_食材別発注制限設定';
                $replace = <<<REPLACE
, CASE WHEN EXISTS(SELECT * FROM [M_食材別発注制限設定] WITH(NOLOCK)
                    WHERE [M_食材別発注制限設定].[企業CD] = [M_企業].[企業CD] AND [業態CD] = 0 AND [店舗CD] <> 0
                      AND EXISTS(SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) WHERE [企業CD] = [M_食材別発注制限設定].[企業CD] AND [発注入力制限機能] = 1))
  THEN 1
  ELSE 0
  END AS M_食材別発注制限設定
REPLACE;
                $sql = str_replace($search, $replace, $sql);
            }
            //プリペアドステートメント
            if ($kigyoCount > 1) {
                //企業複数指定
                $parameterNameList = [];
                foreach (explode(',', $kigyoCode) as $key => $code) {
                    $parameterNameList[] = ':kigyoCode_' . $key;
                }
                $search = 'WHERE [M_企業].[企業CD] = :kigyoCode';
                $replace = 'WHERE [M_企業].[企業CD] IN (' . implode(',', $parameterNameList) . ') ';
                $sql = str_replace($search, $replace, $sql);
                $stmt = $this->prepare($sql);
                foreach (explode(',', $kigyoCode) as $key => $code) {
                    $stmt->bindIntValue('kigyoCode_' . $key, $code);
                }
                //複数項目取得
                $temp = $stmt->selectArrayData();
                $return = [];
                //各企業ごとの取得データをマージする
                foreach ($temp as $row) {
                    foreach ($row as $key => $value) {
                        if ($value === '1' || !key_exists($key, $return)) {
                            $return[$key] = $value;
                        }
                    }
                }
                return $return;
            } else {
                //企業単一指定
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
                //１行の全項目取得用
                return $stmt->selectFirstRow();
            }
        } catch (AspitException $e) {
            //エラー時は無視してデフォルトを返す。
            return $defaultExistsList;
        }
    }

    /**
     * 食材中間テーブル [TMP_食材_店舗使用食材] を生成するストアド [PM_食材中間データ作成] の実行処理。
     *
     * @param string $kigyoCode 企業CD。
     * @param string $tenpoCode 店舗CD。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTemporaryTable(string $kigyoCode, string $tenpoCode)
    {
        $sql = 'EXECUTE :intError = [dbo].[PM_食材中間データ作成] :kigyoCode, :tenpoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->getPDOStatement()->bindParam('intError', $intError);
        //ストアドプロシージャの実行
        try {
            $stmt->executeSql();
        } catch (AspitDatabaseException $e) {
            $this->executeReCreateProcedure();
            throw $e;
        }
        if ($intError != 0) {
            //ストアドプロシージャの内部エラー
            $message = sprintf('PM_食材中間データ作成:プロシージャ内部エラー：[%s]', $intError);
            $this->logger->error($message);
            throw new AspitDatabaseException($message);
        }
    }

    /**
     * [PM_食材中間データ作成]を再作成するプロシージャ[PM_食材中間データ作成_再作成]の実行処理。
     * この処理自体がエラー処理のため、エラー発生を無視する。
     */
    private function executeReCreateProcedure()
    {
        try {
            $sql = 'EXEC [dbo].[PM_食材中間データ作成_再作成] 0';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            //ストアドプロシージャの実行
            $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
    }

    /**
     * 中間テーブルを使用しない場合に利用する WK_食材単価 サブクエリを生成する。
     *
     * @param array $existsList 各テーブルのレコード有無などの情報。
     * @return string $sql WK_食材単価サブクエリ
     * @noinspection PhpUnnecessaryCurlyVarSyntaxInspection
     */
    private function getSqlOfWorkShokuzaiTanka(array $existsList): string
    {
        if ($existsList['新食材']) {
            $sqlDateFrom = 'TMP_食材.開始日';
            $sqlDateTo = 'TMP_食材.終了日';
            $sqlShokuzaiId = 'TMP_食材.食材ID';
        } else {
            $sqlDateFrom = "'0000/00/00'";
            $sqlDateTo = "'9999/99/99'";
            $sqlShokuzaiId = 'TMP_食材.旧食材ID';
        }

        $sql = <<<PARTS
SELECT DISTINCT
       M_店舗.企業CD
      ,M_店舗.店舗CD
      ,M_店舗.業態CD
      ,TMP_食材.企業食材CD
      ,TMP_食材.配送区分
      ,TMP_食材.配送部門CD
PARTS;
        if ($existsList['M_食材店舗単価']) {
            if ($existsList['M_食材地区単価']) {
                //M_食材店舗単価、M_食材地区単価ともにレコードが存在する
                $sql .= <<<PARTS
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.開始日
            WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.開始日
            ELSE {$sqlDateFrom}
       END AS 開始日
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.終了日
            WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.終了日
            ELSE {$sqlDateTo}
       END AS 終了日
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.食材ID
            WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.食材ID
            ELSE {$sqlShokuzaiId}
       END AS 食材ID
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.食材ID枝番
            WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.食材ID枝番
            ELSE 0
       END AS 食材ID枝番
PARTS;
            } else {
                //M_食材店舗単価にのみレコードが存在する
                $sql .= <<<PARTS
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.開始日
            ELSE {$sqlDateFrom}
       END AS 開始日
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.終了日
            ELSE {$sqlDateTo}
       END AS 終了日
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.食材ID
            ELSE {$sqlShokuzaiId}
       END AS 食材ID
      ,CASE WHEN M_食材店舗単価一覧.企業CD IS NOT NULL THEN M_食材店舗単価一覧.食材ID枝番
            ELSE 0
       END AS 食材ID枝番
PARTS;
            }
        } else {
            if ($existsList['M_食材地区単価']) {
                //M_食材地区単価にのみレコードが存在する
                $sql .= <<<PARTS
      ,CASE WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.開始日
            ELSE {$sqlDateFrom}
       END AS 開始日
      ,CASE WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.終了日
            ELSE {$sqlDateTo}
       END AS 終了日
      ,CASE WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.食材ID
            ELSE {$sqlShokuzaiId}
       END AS 食材ID
      ,CASE WHEN M_食材地区単価一覧.企業CD IS NOT NULL THEN M_食材地区単価一覧.食材ID枝番
            ELSE 0
       END AS 食材ID枝番
PARTS;
            } else {
                //M_食材店舗単価、M_食材地区単価ともにレコードが存在しない
                $sql .= <<<PARTS
      ,{$sqlDateFrom} AS 開始日
      ,{$sqlDateTo} AS 終了日
      ,{$sqlShokuzaiId} AS 食材ID
      ,0 AS 食材ID枝番
PARTS;
            }
        }
        //FROM句
        $sql .= <<<PARTS
  FROM M_店舗 WITH(NOLOCK)
  LEFT JOIN (SELECT 0 AS 企業CD, '' AS 企業食材CD, 0 AS 配送区分, 0 AS 配送部門CD) AS TMP_食材
    ON TMP_食材.企業CD = M_店舗.企業CD
PARTS;

        //JOIN句
        $search = "LEFT JOIN (SELECT 0 AS 企業CD, '' AS 企業食材CD, 0 AS 配送区分, 0 AS 配送部門CD) AS TMP_食材";
        if ($existsList['新食材']) {
            //新仕入先が設定されている食材が存在する
            $replace = 'LEFT JOIN M_食材企業単価一覧 AS TMP_食材 WITH(NOLOCK)';
        } else {
            //新仕入先が設定されている食材が存在しない
            $replace = 'LEFT JOIN M_企業食材 AS TMP_食材 WITH(NOLOCK)';
        }
        $sql = str_replace($search, $replace, $sql);

        if ($existsList['M_食材地区単価']) {
            //M_食材地区単価にレコードが存在する
            $sql .= <<<PARTS
  LEFT JOIN M_食材地区単価一覧 WITH(NOLOCK)
    ON M_食材地区単価一覧.企業CD     = M_店舗.企業CD
   AND M_食材地区単価一覧.地区CD     = M_店舗.地区CD
   AND M_食材地区単価一覧.企業食材CD = TMP_食材.企業食材CD
PARTS;
        }
        if ($existsList['M_食材店舗単価']) {
            //M_食材店舗単価にレコードが存在する
            $sql .= <<<PARTS
  LEFT JOIN M_食材店舗単価一覧 WITH(NOLOCK)
    ON M_食材店舗単価一覧.企業CD     = M_店舗.企業CD
   AND M_食材店舗単価一覧.店舗CD     = M_店舗.店舗CD
   AND M_食材店舗単価一覧.企業食材CD = TMP_食材.企業食材CD
PARTS;
        }
        return $sql;
    }
    //endregion
}
