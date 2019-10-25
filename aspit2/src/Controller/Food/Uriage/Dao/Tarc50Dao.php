<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\Food\Uriage\UriageDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;


/**
 * 「Excel帳票出力(画面)」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.30  \No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 新規作成 by 川村
 */
class Tarc50Dao extends UriageDao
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
     * [L_ダウンロード検索条件F]登録用の店舗名取得処理
     *
     * @param  string $fcMode        FCMode
     * @param  string $tenpoKubun    店舗区分
     * @param  string $baseDate      閉店基点日
     * @param  array  $tenpoPkeyList 店舗CD
     * @return string  店舗名
     * @throws AspitDatabaseException DBエラー発生時。
     */

    public function selectTenpoNameForDownloadCriteria(string $fcMode, string $tenpoKubun, string $baseDate, array $tenpoPkeyList): string
    {
        $tenpoList = [];

        //選択店舗が「全ての店舗」を含まない
        if ($tenpoPkeyList && !in_array('0', $tenpoPkeyList)) {
            //SQL構築
            $sql = 'SELECT [店舗名称]';
            $sql .= ' FROM (';
            $sql .= $this->getSelectedTenpoSubQuery_kigyo($fcMode, $tenpoKubun, $baseDate, '');
            $sql .= ') [WK_店舗]';
            $sql .= ' WHERE [WK_店舗].[店舗CD] IN(:tenpoCode)';

            //SQLのINの置き換え
            $suffixList = [];
            $sqlValueList = [];
            foreach ($tenpoPkeyList as $index => $criteria) {
                $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = ":tenpoCode_{$suffix}";
            }
            $sql = str_replace(':tenpoCode', implode(',', $sqlValueList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindSelectedTenpoValue($stmt, $fcMode, $tenpoKubun, $baseDate, '');

            foreach ($tenpoPkeyList as $index => $criteria) {
                $suffix = $suffixList[$index];
                $stmt->bindIntValue('tenpoCode_' . $suffix, substr($criteria, 8, 4));
            }

            // 店舗名称取得
            $tenpoList = $stmt->selectFirstCol();
        }

        // 表示店舗名整形
        $tenpoCount = count($tenpoList);
        if ($tenpoCount > 1) {
            $tenpoName = $tenpoList[0] . ' 他' . ($tenpoCount - 1) . '店舗';
        } else if ($tenpoCount === 1) {
            $tenpoName = $tenpoList[0];
        } else {
            $tenpoName = '全ての店舗';
        }

        return $tenpoName;
    }
}
