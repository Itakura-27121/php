<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * [M_ｺﾝﾄﾛｰﾙ]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.30  No.18_041  食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 松尾
 * @version  Rev 19.4.17  No.18_015 軽減税率対応(s-57) 新軽減税率、旧軽減税率の項目追加 by 松尾
 */
class MControlDao extends BaseAspitFoodDao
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
     * [M_ｺﾝﾄﾛｰﾙ] のデータ取得処理
     *
     * @return array [M_ｺﾝﾄﾛｰﾙ] のデータ配列
     * @throws AspitDatabaseException   DBエラー発生時
     */
    public function selectData(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [新消費税率]
      ,[新消費税開始日]
      ,[旧消費税率]
      ,[旧消費税開始日]
      ,[発注日切替時間]
      ,[FAX送信ﾌｫﾙﾀﾞ]
      ,[FAX業者IPｱﾄﾞﾚｽ]
      ,[FAX業者ﾕｰｻﾞID]
      ,[FAX業者ﾊﾟｽﾜｰﾄﾞ]
      ,[発注F保存日数]
      ,[ﾒﾆｭｰ予測F保存日数]
      ,[入出荷予定F保存日数]
      ,[仕入F保存月数]
      ,[支払F保存月数]
      ,[売上F保存月数]
      ,[食材M開始日変更日数]
      ,[前回集計日時]
      ,[買掛締ｴﾗｰﾌｧｲﾙﾊﾟｽ]
      ,[ﾏｽﾀ受信ﾌｧｲﾙﾊﾟｽ]
      ,[ﾏｽﾀ更新済ﾌｧｲﾙﾊﾟｽ]
      ,[ﾃﾞｰﾀ受信ﾌｧｲﾙﾊﾟｽ]
      ,[ﾃﾞｰﾀ送信ﾌｧｲﾙﾊﾟｽ]
      ,[ASP担当ﾒｰﾙｱﾄﾞﾚｽ]
      ,[応援最終集計日時]
      ,[POSﾃﾞｰﾀ受信ﾊﾟｽ]
      ,[CSV更新送信ｱﾄﾞﾚｽ]
      ,[前回出荷抽出日時]
      ,[新消費税区分使用ﾌﾗｸﾞ]
      ,[ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ]
      ,[伝票明細入力対象使用ﾌﾗｸﾞ]
      ,[軽減税率開始日]
      ,[旧軽減税率]
      ,[新軽減税率]
      ,[適格請求書開始日]
      ,[ﾕｰｻﾞID]
      ,[更新日付]
  FROM [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [ID] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //レコード無しはあり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }
}
