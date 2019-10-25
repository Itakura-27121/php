<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\Food\GetsudoTrait;

/**
 * [M_企業]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.7.31  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760)・selectByKigyoCode()を追加 by 吉村
 * @version  Rev 19.8.9   No.18_015 軽減税率対応(s-57) selectExistData()を追加 by 吉村
 */
class MKigyoDao extends BaseAspitFoodDao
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
     * [M_企業]存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistData(string $kigyoCode): bool
    {
        $sql = 'SELECT * FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_企業]情報取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return array [M_企業]情報の一次元配列。
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectByKigyoCode(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT
 [企業CD]
,[企業名称]
,[企業略称]
,[企業ｶﾅ名称]
,[代表者名]
,[所在地郵便番号]
,[所在地1]
,[所在地2]
,[電話番号]
,[FAX番号]
,[資本金]
,[年商]
,[従業員数]
,[ASP担当窓口]
,[ASP担当窓口連絡先]
,[ASP担当窓口ﾒｰﾙｱﾄﾞﾚｽ]
,[ASP担当窓口副窓口]
,[ASP担当窓口副窓口連絡先]
,[ASP担当窓口副窓口ﾒｰﾙｱﾄﾞﾚｽ]
,[取引銀行CD]
,[取引銀行支店CD]
,[預金種別]
,[口座番号]
,[口座名]
,[決算月]
,[決算日]
,[発注締時間1]
,[発注締時間2]
,[発注締時間3]
,[発注締時間4]
,[締日]
,[支払ｻｲﾄ]
,[支払日]
,[支払方法]
,[合計端数桁数]
,[合計端数処理区分]
,[消費税区分]
,[消費税計算区分]
,[消費税端数桁数]
,[消費税端数処理区分]
,[仕入開始伝票番号]
,[仕入終了伝票番号]
,[仕入最終伝票番号]
,[支払開始伝票番号]
,[支払終了伝票番号]
,[支払最終伝票番号]
,[単価訂正区分]
,[売掛開始伝票番号]
,[売掛終了伝票番号]
,[売掛最終伝票番号]
,[週初日]
,[週初曜日]
,[年度ﾌﾗｸﾞ]
,[月度ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }

    /**
     * 決算日からの閉店基点日取得処理。
     *
     * ※[M_企業]のレコードなし時はシステム日付を返却する。
     *
     * @param string $fcmode     FCMode。
     * @param string $tenpoKubun 抽出店舗区分。
     * @return string 閉店基点日(yyyy/MM/dd)
     * @throws AspitException DBエラー発生時
     */
    public function selectBaseDateByKessanDay(string $fcmode, string $tenpoKubun): string
    {
        //-->企業マスタから決算日＆月度フラグを取得
        //SQL構築
        $sql = '';
        $sql .= 'SELECT';
        $sql .= ' [M_企業].[決算日]';
        $sql .= ',[M_企業].[月度ﾌﾗｸﾞ]';
        $sql .= ' FROM [M_企業] WITH(NOLOCK)';
        $sql .= ' INNER JOIN ';
        $sql .= '(';
        $sql .= $this->getSelectedKigyoSubQuery($fcmode, $tenpoKubun, '', 'prefix');
        $sql .= ') AS 抽出企業';
        $sql .= ' ON 抽出企業.[企業CD] = [M_企業].[企業CD]';
        $sql .= ' ORDER BY';
        $sql .= ' 抽出企業.[ソート用企業]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedKigyoValue($stmt, $fcmode, $tenpoKubun, '', 'prefix');
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //レコードなし時、デフォルト値
            return date_create('now')->format('Y/m/d');
        }
        $stmt = NULL;

        //-->決算日から起点日取得
        return $this->getGetsudoDateByDate('today', $row['決算日'])['from'];
    }


    //getGetsudo()とgetGetsudoDate()とgetGetsudoDateByDate()を追加
    use GetsudoTrait;
}
