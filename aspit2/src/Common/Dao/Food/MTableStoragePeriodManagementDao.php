<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;


//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\ReferLimitDate;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;

/**
 * [M_ﾃｰﾌﾞﾙ保存期間管理]、[M_ﾃｰﾌﾞﾙ保存企業別期間管理] のDAOクラス。
 *
 * 実質、テーブル参照下限日付取得用。
 * ReferLimitDateも参照。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.31  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760)・新規作成 by 吉村
 */
class MTableStoragePeriodManagementDao extends BaseAspitFoodDao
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
     * テーブル参照下限日付情報の取得処理。
     *
     * ※利用メリットが薄いと判断したため、ASP版と異なりワークテーブル（[WM_テーブル参照下限期間]）を使用していません。
     * ※企業セレクトありの画面で使用する際は、企業セレクト変更のたびに呼び出すようにしてください。
     *
     * @param array        $tableNameList テーブル名リスト
     * @param string|array $kigyo         企業CD、または企業CDリスト（※使用するすべての企業CDを指定すること・0指定不可）
     * @return ReferLimitDate テーブル参照下限日付のアイテムインスタンス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectReferLimitDateByTableList(array $tableNameList, $kigyo): ReferLimitDate
    {
        $sql = <<<SQL
SELECT
 [M_ﾃｰﾌﾞﾙ保存期間管理].[ﾃｰﾌﾞﾙID]
,[M_ﾃｰﾌﾞﾙ保存期間管理].[ﾃｰﾌﾞﾙ名]
,ISNULL([M_ﾃｰﾌﾞﾙ保存企業別期間管理].[参照区分], [M_ﾃｰﾌﾞﾙ保存期間管理].[参照区分]) AS 参照区分
,ISNULL([M_ﾃｰﾌﾞﾙ保存企業別期間管理].[参照期間], [M_ﾃｰﾌﾞﾙ保存期間管理].[参照期間]) AS 参照期間
,[M_企業].[決算月]
,[M_企業].[年度ﾌﾗｸﾞ]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
 FROM [M_ﾃｰﾌﾞﾙ保存期間管理] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 LEFT JOIN [M_ﾃｰﾌﾞﾙ保存企業別期間管理] WITH(NOLOCK)
 ON [M_ﾃｰﾌﾞﾙ保存企業別期間管理].[ﾃｰﾌﾞﾙID] = [M_ﾃｰﾌﾞﾙ保存期間管理].[ﾃｰﾌﾞﾙID]
 AND [M_ﾃｰﾌﾞﾙ保存企業別期間管理].[企業CD] = [M_企業].[企業CD]
 AND [M_ﾃｰﾌﾞﾙ保存企業別期間管理].[参照期間] <> 0
 WHERE [M_ﾃｰﾌﾞﾙ保存期間管理].[ﾃｰﾌﾞﾙ名] IN (:tableName)
 AND [M_企業].[企業CD] = :kigyoCode
 AND ISNULL([M_ﾃｰﾌﾞﾙ保存企業別期間管理].[参照期間], [M_ﾃｰﾌﾞﾙ保存期間管理].[参照期間]) <> 0
SQL;
        //テーブル名は置き換えを行う
        $tableNameSuffixList = [];
        $sqlValueList = [];
        foreach ($tableNameList as $index => $tableName) {
            $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
            $tableNameSuffixList[$index] = $suffix;
            $sqlValueList[] = ":tableName_{$suffix}";
        }
        $sql = str_replace(':tableName', implode(',', $sqlValueList), $sql);

        //$kigyoが配列の場合は置き換えを行う
        $kigyoSuffixList = [];
        if (is_array($kigyo)) {
            $sqlValueList = [];
            foreach ($kigyo as $index => $kigyoCode) {
                $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                $kigyoSuffixList[$index] = $suffix;
                $sqlValueList[] = ":kigyoCode_{$suffix}";
            }
            $sql = str_replace('[M_企業].[企業CD] = :kigyoCode', '[M_企業].[企業CD] IN (' . implode(',', $sqlValueList) . ')', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if (is_array($kigyo)) {
            foreach ($kigyo as $index => $kigyoCode) {
                $suffix = $tableNameSuffixList[$index];
                $stmt->bindStrValue('kigyoCode_' . $suffix, $kigyoCode);
            }
        } else {
            $stmt->bindIntValue('kigyoCode', $kigyo);
        }
        foreach ($tableNameList as $index => $tableName) {
            $suffix = $tableNameSuffixList[$index];
            $stmt->bindStrValue('tableName_' . $suffix, $tableName);
        }
        //２次元配列取得用
        $list = $stmt->selectArrayData();


        //最新日（値が最大）を求める
        $limitDate = '';
        $limitItem = [
            '決算月' => '',
            '決算日' => '',
            '年度ﾌﾗｸﾞ' => '',
            '月度ﾌﾗｸﾞ' => '',
        ];
        foreach ($list as $item) {
            //下限日付を算出
            switch ($item['参照区分']) {
                case '0':
                    //年：（当年度-(参照期間)年）の年度開始日を取得
                    $currentNendo = $this->getNendoByDate('today', $item['決算月'], $item['決算日'], $item['年度ﾌﾗｸﾞ'], $item['月度ﾌﾗｸﾞ']);
                    $targetNendo = (string)((int)$currentNendo - (int)$item['参照期間']);
                    $tempDate = $this->getNendoDateByNendo($targetNendo, $item['決算月'], $item['決算日'], $item['年度ﾌﾗｸﾞ'], $item['月度ﾌﾗｸﾞ'])['from'];
                    break;
                case '1':
                    //月：（当月度-(参照期間)月）の月度開始日を取得
                    $currentGetsudo = $this->getGetsudo('today', $item['決算日'], $item['月度ﾌﾗｸﾞ']);
                    $targetGetsudo = date_create_immutable($currentGetsudo . '/01')->modify("-{$item['参照期間']} month")->format('Y/m');
                    $tempDate = $this->getGetsudoDate($targetGetsudo, $item['決算日'], $item['月度ﾌﾗｸﾞ'])['from'];
                    break;
                case '2':
                    //日：システム日付-(参照期間)日
                    $tempDate = date_create_immutable('today')->modify("-{$item['参照期間']} day")->format(DateTimeUtility::DATE);
                    break;
                default:
                    $tempDate = '';
                    break;
            }
            //最新日（値が最大）となる下限日付を求める
            if ($limitDate < $tempDate) {
                $limitDate = $tempDate;
                $limitItem = $item;
            }
        }
        return new ReferLimitDate($limitDate, $limitItem['決算月'], $limitItem['決算日'], $limitItem['年度ﾌﾗｸﾞ'], $limitItem['月度ﾌﾗｸﾞ']);
    }

    //getGetsudo()とgetGetsudoDate()とgetGetsudoDateByDate()を追加
    use GetsudoTrait;
    //getNendoByDate()とgetNendoByGetsudo()とgetNendoGetsudoByNendo()とgetNendoDateByNendo()を追加
    use NendoTrait;
}
