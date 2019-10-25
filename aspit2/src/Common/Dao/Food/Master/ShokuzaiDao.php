<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Master;


//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * 食材関係のDAOクラス。
 *
 * @category DataAccessObject
 */
class ShokuzaiDao extends BaseAspitFoodDao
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
     * 「M_業者企業食材」リストデータ存在チェック処理。
     * @return bool
     * @param   string $gyoshaCode 業者CD
     * @param   string $kigyoShokuzaiCode 企業食材CD
     * @param   string $gyoshaShokuzaiCode 業者食材CD
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMGyoshaKigyoShokuzaiByKey($gyoshaCode,$kigyoShokuzaiCode,$gyoshaShokuzaiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_業者企業食材] WITH(NOLOCK) 
WHERE M_業者企業食材.[企業CD] = :kigyoCode
  AND M_業者企業食材.[業者CD] = :gyoshaCode
  AND M_業者企業食材.[企業食材CD] = :kigyoShokuzaiCode
  AND M_業者企業食材.[業者食材CD] = :gyoshaShokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        $stmt->bindStrValue('gyoshaShokuzaiCode', $gyoshaShokuzaiCode);

        //存在チェック
        return $stmt->selectExistData();
    }


}
