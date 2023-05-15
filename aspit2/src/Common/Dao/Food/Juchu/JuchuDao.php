<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Juchu;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;

/**
 * 受注系機能共通用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.28  No.18_015 軽減税率対応(s-57) 新規作成 by 鈴木
 * @version  Rev 19.6.14  No.18_015 軽減税率対応(s-57) メソッド追加 by 吉村
 * @version  Rev 19.8.6   No.18_015 軽減税率対応(s-57) メソッド追加 by 松尾
 * @version  Rev 19.8.23  No.18_015 軽減税率対応(s-57) 企業ユーザ対応 by 吉村
 * @version  Rev 19.9.6   No.18_015 軽減税率対応(s-57) メソッド追加 by 松尾
 * @version  Rev 23.4.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */
class JuchuDao extends BaseAspitFoodDao
{
    //region 内部ロジック用のフィールド
    /** @var string 作業ユーザ利用者区分 */
    private $userType;
    /** @var string 作業ユーザ仕入先CD */
    private $shiiresakiCode;
    /** @var string 作業ユーザ営業所CD */
    private $eigyoshoCode;
    /** @var string 作業ユーザ企業CD */
    private $kigyoCode;
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        $aspitSession = $this->getAspitSession();
        $this->userType = $aspitSession->workUserType();
        if ($this->userType === UserType::HONBU) {
            $this->kigyoCode = $aspitSession->workComCode();
        } else {
            $this->shiiresakiCode = $aspitSession->workComCode();
            $this->eigyoshoCode = $aspitSession->workBrcCode();
        }
    }


    //region 設定マスタ参照系メソッド


    /**
     * [M_発注ｺﾝﾄﾛｰﾙ]存在チェック処理。
     *
     * @return bool [M_発注ｺﾝﾄﾛｰﾙ]有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistHacchuControl(): bool
    {
        switch ($this->userType) {
            case UserType::HONBU:
                //SQL構築
                $sql = "SELECT TOP 1 * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 摘要区分使用可否チェック処理。
     *
     * @return bool 摘要区分使用可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistSummaryKubun(): bool
    {
        switch ($this->userType) {
            case UserType::SHIIRE:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_摘要管理] WITH(NOLOCK)
INNER JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_摘要管理].[企業CD] = [M_企業仕入先].[企業CD]
  AND [M_摘要管理].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [M_摘要管理].[仕入先CD] = :shiiresakiCode
  AND [M_摘要管理].[摘要区分] > 0
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
                break;
            case UserType::HONBU:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_摘要管理] WITH(NOLOCK)
INNER JOIN [M_食材在庫情報_卸] WITH(NOLOCK)
  ON [M_摘要管理].[企業CD] = [M_食材在庫情報_卸].[企業CD]
  AND [M_摘要管理].[仕入先CD] = [M_食材在庫情報_卸].[業者CD]
WHERE [M_摘要管理].[企業CD] = :kigyoCode
  AND [M_摘要管理].[摘要区分] > 0
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 備考区分使用可否チェック処理。
     *
     * @return bool 備考区分使用可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistRemarksKubun(): bool
    {
        switch ($this->userType) {
            case UserType::SHIIRE:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_摘要管理] WITH(NOLOCK)
INNER JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_摘要管理].[企業CD] = [M_企業仕入先].[企業CD]
  AND [M_摘要管理].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [M_摘要管理].[仕入先CD] = :shiiresakiCode
  AND [M_摘要管理].[備考区分] > 0
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
                break;
            case UserType::HONBU:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_摘要管理] WITH(NOLOCK)
INNER JOIN [M_食材在庫情報_卸] WITH(NOLOCK)
  ON [M_摘要管理].[企業CD] = [M_食材在庫情報_卸].[企業CD]
  AND [M_摘要管理].[仕入先CD] = [M_食材在庫情報_卸].[業者CD]
WHERE [M_摘要管理].[仕入先CD] = :kigyoCode
  AND [M_摘要管理].[備考区分] > 0
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();

        }
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 発注区分対象使用可否チェック処理。
     *
     * @return bool 発注区分対象使用可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistHacchuKubun(): bool
    {
        switch ($this->userType) {
            case UserType::SHIIRE:
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_取引設定] WITH(NOLOCK)
INNER JOIN [M_配送基本2014_追加] WITH(NOLOCK)
  ON [M_取引設定].[企業CD] = [M_配送基本2014_追加].[企業CD]
  AND [M_取引設定].[仕入先CD] = [M_配送基本2014_追加].[仕入先CD]
WHERE [M_取引設定].[仕入先CD] = :shiiresakiCode
  AND [M_取引設定].[追加配送区分] = 1
SQL;

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
                break;
            case UserType::HONBU:
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_取引設定] WITH(NOLOCK)
INNER JOIN [M_配送基本2014_追加] WITH(NOLOCK)
  ON [M_取引設定].[企業CD] = [M_配送基本2014_追加].[企業CD]
  AND [M_取引設定].[仕入先CD] = [M_配送基本2014_追加].[仕入先CD]
WHERE [M_取引設定].[企業CD] = :kigyoCode
  AND [M_取引設定].[追加配送区分] = 1
SQL;

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 納品日の置換データ取得処理。
     *
     * @return array 納品日の置換データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectReplaceDataForNouhinDate(): array
    {
        switch ($this->userType) {
            case UserType::SHIIRE:
                //SQL構築
                $sql = <<<SQL
SELECT
  [元ﾗﾍﾞﾙ]
 ,[置換ﾗﾍﾞﾙ]
FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
WHERE [企業区分] = 2
  AND [企業CD] = :shiiresakiCode
  AND [元ﾗﾍﾞﾙ] = '納品日'
SQL;

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
                break;
            case UserType::HONBU:
                //SQL構築
                $sql = <<<SQL
SELECT
  [元ﾗﾍﾞﾙ]
 ,[置換ﾗﾍﾞﾙ]
FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
WHERE [企業区分] = 3
  AND [企業CD] = :kigyoCode
  AND [元ﾗﾍﾞﾙ] = '納品日'
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();

        }

        return $stmt->selectKeyValueData() + ['納品日' => '納品日'];
    }

    /**
     * ピッキング日使用可否チェック処理。
     *
     * @return bool ピッキング日使用可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistPickingDate(): bool
    {
        switch ($this->userType) {
            case UserType::SHIIRE:
                $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_配送基本2014] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
   AND (
        [ﾋﾟｯｷﾝｸﾞ日1] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日2] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日3] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日4] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日5] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日6] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日7] <> -1
   )
SQL;

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
                break;
            case UserType::HONBU:
                $sql = <<<SQL
SELECT TOP 1 *
  FROM [M_配送基本2014] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND (
        [ﾋﾟｯｷﾝｸﾞ日1] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日2] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日3] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日4] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日5] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日6] <> -1
     OR [ﾋﾟｯｷﾝｸﾞ日7] <> -1
   )
SQL;

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 指定納品曜日のピッキングリードタイム取得処理。
     *
     * @param string $kigyoCode           企業CD
     * @param string $tenpoCode           店舗CD
     * @param string $deliveryPatternCode 配送ﾊﾟﾀｰﾝCD
     * @param string $nouhinDate          納品日
     * @return string ピッキングリードタイム
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectPickingLeadTime(string $kigyoCode, string $tenpoCode, string $deliveryPatternCode, string $nouhinDate): string
    {
        $weekdayNumber = DateTimeUtility::getWeekdayNumber(date_create($nouhinDate));
        $pickingDateColName = "[ﾋﾟｯｷﾝｸﾞ日{$weekdayNumber}]";
        $sql = <<<SQL
SELECT TOP 1
       ISNULL({$pickingDateColName}, -1) AS リードタイム
  FROM [M_配送基本2014] WITH(NOLOCK)
 WHERE [企業CD]      = :kigyoCode
   AND [仕入先CD]    = :shiiresakiCode
   AND [営業所CD]   IN (0, :eigyoshoCode)
   AND [店舗CD]     IN (0, :tenpoCode)
   AND [配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
 ORDER BY
       [店舗CD] DESC, [営業所CD] DESC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $this->eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternCode);
        //存在チェック
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '-1';
        }
    }

    /**
     * ソフメリ使用企業の存在チェック処理。
     *
     * 発注書兼納品書No.使用可否として参照可能。
     *
     * @return bool 発注書兼納品書No.使用可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistUseSoftMerit(): bool
    {
        switch ($this->userType) {
            case UserType::SHIIRE:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1 *
FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE EXISTS (
  SELECT *
  FROM [M_店舗仕入先選択] WITH(NOLOCK)
  LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
    ON [M_仕入先営業所設定].[企業CD] = [M_店舗仕入先選択].[企業CD]
    AND [M_仕入先営業所設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
    AND [M_仕入先営業所設定].[店舗CD] = [M_店舗仕入先選択].[店舗CD]
  WHERE [M_店舗仕入先選択].[企業CD] = [M_発注ｺﾝﾄﾛｰﾙ].[企業CD]
    AND [M_店舗仕入先選択].[仕入先CD] = :shiiresakiCode
    AND [M_仕入先営業所設定].[営業所CD] = :eigyoshoCode
)
AND ｿﾌﾒﾘ使用ﾌﾗｸﾞ = 1
SQL;
                if ($this->eigyoshoCode === '0') {
                    // 作業ユーザが営業所なしの場合
                    $sql = str_replace('= :eigyoshoCode', 'IS NULL', $sql);;
                }

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
                if ($this->eigyoshoCode !== '0') {
                    // 作業ユーザが営業所ありの場合
                    $stmt->bindIntValue('eigyoshoCode', $this->eigyoshoCode);
                }
                break;
            case UserType::HONBU:
                //SQL構築
                $sql = <<<SQL
SELECT TOP 1 * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
AND ｿﾌﾒﾘ使用ﾌﾗｸﾞ = 1
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->kigyoCode);
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 営業所無しユーザ全営業所操作フラグチェック処理。
     *
     * @return bool ログイン営業所CD = 0 かつ M_仕入先.営業所無しユーザ全営業所操作フラグ = 1 であるかどうか
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistAllEigyoshoControlFlg(): bool
    {
        if ($this->eigyoshoCode === '0' and $this->userType === UserType::SHIIRE) {
            // SQL構築
            $sql = <<<SQL
SELECT TOP 1 *
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
  AND [M_仕入先].[営業所無しユーザ全営業所操作フラグ] = 1
SQL;

            // プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);

            // 存在チェック
            return $stmt->selectExistData();
        } else {
            return false;
        }
    }

    /**
     * 発注NO指定使用可否チェック処理。
     *
     * @return bool 発注NO指定使用可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    protected function selectExistHacchuNoDesignation(): bool
    {
        if ($this->userType === UserType::SHIIRE) {
            // SQL構築
            $sql = <<<SQL
SELECT TOP 1 *
FROM [M_FTP企業管理_新] WITH(NOLOCK)
LEFT JOIN [M_企業仕入先]
ON [M_企業仕入先].[企業CD] = [M_FTP企業管理_新].[企業CD]
WHERE [M_企業仕入先].[仕入先CD] = :shiiresakiCode
SQL;

            // プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $this->shiiresakiCode);
            // 存在チェック
            return $stmt->selectExistData();
        } else {
            return false;
        }
    }

//endregion

//region 売上伝票入力系画面用
    /**
     * OUT_店舗伝票合計金額がNULLかどうかのチェック処理
     *
     * @param string $createDateTime 計算用ワーク登録日時
     * @return bool NULLデータが存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsIsNullOutTenpoDenpyoSummaryKingaku($createDateTime): bool
    {
        $sql = <<<SQL
SELECT *
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [OUT_店舗伝票合計金額] IS NULL
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectExistData();
    }
//endregion

}
