<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;

/**
 * テスト画面用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.12 新規作成 by 吉村
 */
class TestDao extends BaseAspitFoodDao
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
     * [M_メニュー定義].[LinkURL]のリスト取得。
     *
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectMenuLinkUrlList(): array
    {
        //SQL
        $sql = "SELECT DISTINCT LinkURL FROM M_ﾒﾆｭｰ定義 WHERE LinkURL > ''";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }

    /**
     * 2100個以上のパラメータでINSERTするサンプルコード
     *
     * @param array $requestData 要求パラメータ群
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insert2100Sample(array $requestData): int
    {
        $userId = $this->getAspitSession()->logonUserId();
        $updateDateTime = date_create()->format(DateTimeUtility::DATE_TIME);

        //まずレコードのリストの形にする
        $recordList = [];
        $count = $requestData['count'];
        for ($idx = 0; $idx < $count; $idx++) {
            $record = [
                'code'     => $requestData['code_' . $idx],
                'name'     => $requestData['name_' . $idx],
                'kubun'    => $requestData['kubun_' . $idx],
                'amount'   => $requestData['amount_' . $idx],
                'rate'     => $requestData['rate_' . $idx],
                'fileName' => $requestData['fileName_' . $idx],
            ];
            $recordList[] = $record;
        }

        //SQLServerに１つのSQLで2100個以上のパラメータを渡すとエラーになるので調整する。
        //※後述のＳＱＬの場合は、１レコード毎に８個パラメータがあるので、８×250＝2000＜2100となる。
        //  よって、250レコードずつなら問題なく処理できるので、レコード250件のリストのリストを作る。
        $record250 = [];
        $record250List = [];
        foreach ($recordList as $record) {
            $record250[] = $record;
            if (count($record250) === 250) {
                $record250List[] = $record250;
                $record250 = [];
            }
        }
        if ($record250) {
            $record250List[] = $record250;
        }

        //SQL構築
        $baseSql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:code,:name,:kubun,:amount,:rate,:fileName,:userId,:updateDateTime)
SQL;
        $resultCount = 0;
        foreach ($record250List as $record250) {
            $parameterInfoList = new ParameterInfoList();
            $valuesList = [];
            foreach ($record250 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $valuesList[] = "(:code_$suffix,:name_$suffix,:kubun_$suffix,:amount_$suffix,:rate_$suffix,:fileName_$suffix,:userId_$suffix,:updateDateTime_$suffix,";
                $parameterInfoList->addIntValue("code_$suffix", $record['code']);
                $parameterInfoList->addStrValue("name_$suffix", $record['name']);
                $parameterInfoList->addIntValue("kubun_$suffix", $record['kubun']);
                $parameterInfoList->addIntValue("amount_$suffix", $record['amount']);
                $parameterInfoList->addDecValue("rate_$suffix", $record['rate']);
                $parameterInfoList->addStrValue("fileName_$suffix", $record['fileName']);
                $parameterInfoList->addStrValue("userId_$suffix", $userId);
                $parameterInfoList->addStrValue("updateDateTime_$suffix", $updateDateTime);
            }
            $sql = str_replace("(:code,:name,:kubun,:amount,:rate,:fileName,:userId,:updateDateTime)", implode(',', $valuesList), $baseSql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //更新系SQL実行
            $resultCount += $stmt->executeSql();
        }
        return $resultCount;
    }

    /**
     * @throws AspitDatabaseException
     */
    public function selectHolidayList(string $dateFrom, string $dateTo): array
    {
        //SQL
        $sql = 'SELECT [年月日] FROM [M_祝祭日] WITH(NOLOCK) WHERE [年月日] BETWEEN :dateFrom AND :dateTo';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dateFrom', $dateFrom);
        $stmt->bindStrValue('dateTo', $dateTo);
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }

}
