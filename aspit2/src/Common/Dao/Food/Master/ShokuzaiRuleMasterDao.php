<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Master;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;

/**
 * [M_食材登録ﾙｰﾙ] のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.12.13 No.18_041  食材マスタ関連機能改修 新規作成 by 吉村
 * @version  Rev 20.9.24  No.177 新規食材承認時の食材コード自動採番エラーチェック処理改修（s-1074） by 松尾
 */
class ShokuzaiRuleMasterDao extends BaseAspitFoodDao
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
     * ShokuzaiRuleMasterの取得処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $shiiresakiCode 仕入先CD
     * @return ShokuzaiRuleMaster [M_食材登録ﾙｰﾙ]のアイテムクラス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiRuleMaster(string $kigyoCode, string $shiiresakiCode): ShokuzaiRuleMaster
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 現設定ﾙｰﾙ.[企業CD]
,現設定ﾙｰﾙ.[仕入先CD]
,現設定ﾙｰﾙ.[企業食材CD桁数区分]
,現設定ﾙｰﾙ.[企業食材CD桁数]
,現設定ﾙｰﾙ.[企業食材CD頭文字区分]
,現設定ﾙｰﾙ.[企業食材CD頭文字]
,現設定ﾙｰﾙ.[使用コード範囲区分]
,現設定ﾙｰﾙ.[使用コード範囲開始]
,現設定ﾙｰﾙ.[使用コード範囲終了]
,現設定ﾙｰﾙ.[自動付番区分]
,現設定ﾙｰﾙ.[食材名称登録ルール]
,現設定ﾙｰﾙ.[新規登録権限区分]
,現設定ﾙｰﾙ.[更新権限区分]
,現設定ﾙｰﾙ.[企業食材CD入力制御]
,現設定ﾙｰﾙ.[企業食材名称入力制御]
,現設定ﾙｰﾙ.[企業食材ｶﾅ名称入力制御]
,現設定ﾙｰﾙ.[規格入力制御]
,現設定ﾙｰﾙ.[食材大分類入力制御]
,現設定ﾙｰﾙ.[食材大分類入力制御初期値区分]
,現設定ﾙｰﾙ.[食材大分類入力制御初期値]
,現設定ﾙｰﾙ.[食材中分類入力制御]
,現設定ﾙｰﾙ.[食材中分類入力制御初期値区分]
,現設定ﾙｰﾙ.[食材中分類入力制御初期値]
,現設定ﾙｰﾙ.[企業規格委任区分]
,現設定ﾙｰﾙ.[業者食材CD承認通知]
,現設定ﾙｰﾙ.[業者食材名称承認通知]
,現設定ﾙｰﾙ.[業者食材ｶﾅ名称承認通知]
,現設定ﾙｰﾙ.[規格承認通知]
,現設定ﾙｰﾙ.[規格ｶﾅ承認通知]
,現設定ﾙｰﾙ.[配送ﾊﾟﾀｰﾝ承認通知]
,現設定ﾙｰﾙ.[相場品の売価変更承認通知]
,企業基本ﾙｰﾙ.[商品情報管理更新権限区分]
,現設定ﾙｰﾙ.[添付ﾌｧｲﾙ編集権限区分]
,企業基本ﾙｰﾙ.[食材中分類必須区分]
,現設定ﾙｰﾙ.[ﾕｰｻﾞID]
,現設定ﾙｰﾙ.[更新日付]
 FROM [M_食材登録ﾙｰﾙ] AS 現設定ﾙｰﾙ WITH(NOLOCK)
 LEFT JOIN [M_食材登録ﾙｰﾙ] AS 企業基本ﾙｰﾙ WITH(NOLOCK)
 ON 企業基本ﾙｰﾙ.[企業CD] = 現設定ﾙｰﾙ.[企業CD]
 AND 企業基本ﾙｰﾙ.[仕入先CD] = 0
 WHERE 現設定ﾙｰﾙ.[企業CD] = :kigyoCode
 AND 現設定ﾙｰﾙ.[仕入先CD] IN (0, :shiiresakiCode)
 ORDER BY 現設定ﾙｰﾙ.[仕入先CD] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        //２次元配列取得用
        try {
            return new ShokuzaiRuleMaster($stmt->selectFirstRow());
        } catch (AspitNoRecordException $e) {
            //既定値で初期化して返却
            return new ShokuzaiRuleMaster([]);
        }
    }

    /**
     * 企業食材の自動付番コード取得処理。
     *
     * @param  string             $kigyoCode               企業CD
     * @param  string             $shiiresakiCode          仕入先CD
     * @param  string             $gyoshaShokuzaiCode      業者食材CD
     * @param  string             $beforeKigyoShokuzaiCode 前回の企業食材CD（再付番時のみ指定。規定値：空文字）
     * @param  ShokuzaiRuleMaster $shokuzaiRuleMaster      [M_食材登録ﾙｰﾙ] のアイテムクラス（省略した場合は企業CD、仕入先CDをもとに取得）
     * @return array                                       [
     *                                                     'shokuzaiRuleMaster'    => {ShokuzaiRuleMaster} 食材登録ルールマスタ,
     *                                                     'autoKigyoShokuzaiCode' => {string} 自動付番された企業食材CD（付番失敗時は空文字）
     *                                                     'errorMessage'          => {string} エラーメッセージ（付番成功時は空文字）
     *                                                     ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRuleAndAutoKigyoShokuzaiCode(string $kigyoCode, string $shiiresakiCode, string $gyoshaShokuzaiCode, string $beforeKigyoShokuzaiCode = '', ShokuzaiRuleMaster $shokuzaiRuleMaster = null): array
    {
        if (is_null($shokuzaiRuleMaster)) {
            //引数の食材登録ルールマスタが省略された場合は、企業CDと仕入先CDをもとに取得
            $shokuzaiRuleMaster = $this->selectShokuzaiRuleMaster($kigyoCode, $shiiresakiCode);
        }
        return $this->selectAutoKigyoShokuzaiCode($kigyoCode, $gyoshaShokuzaiCode, $beforeKigyoShokuzaiCode, $shokuzaiRuleMaster);
    }

    /**
     * 企業食材の自動付番コード取得処理。
     *
     * @param  string             $kigyoCode               企業CD
     * @param  string             $gyoshaShokuzaiCode      業者食材CD
     * @param  string             $beforeKigyoShokuzaiCode 前回の企業食材CD（再付番時のみ指定。規定値：空文字）
     * @param  ShokuzaiRuleMaster $shokuzaiRuleMaster      [M_食材登録ﾙｰﾙ] のアイテムクラス
     * @return array                                       [
     *                                                     'shokuzaiRuleMaster'    => {ShokuzaiRuleMaster} 食材登録ルールマスタ,
     *                                                     'autoKigyoShokuzaiCode' => {string} 自動付番された企業食材CD（付番失敗時は空文字）
     *                                                     'errorMessage'          => {string} エラーメッセージ
     *                                                     ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectAutoKigyoShokuzaiCode(string $kigyoCode, string $gyoshaShokuzaiCode, string $beforeKigyoShokuzaiCode, ShokuzaiRuleMaster $shokuzaiRuleMaster): array
    {
        $autoKigyoShokuzaiCode = '';
        $errorMessage = '';

        if ($shokuzaiRuleMaster->isAutoNumberRange()) {
            //使用コード範囲にしたがって自動付番する
            $autoKigyoShokuzaiCode = (string)((int)$this->selectLastKigyoShokuzaiCodeSuffix($kigyoCode, $shokuzaiRuleMaster) + 1);
            //ゼロ埋め
            $autoKigyoShokuzaiCode = str_pad($autoKigyoShokuzaiCode, $shokuzaiRuleMaster->getShokuzaiCodeSuffixLength(), '0', STR_PAD_LEFT);
            //範囲チェック
            if ($autoKigyoShokuzaiCode > $shokuzaiRuleMaster->get("使用コード範囲終了")) {
                //上限超過は付番ＮＧ
                if ($beforeKigyoShokuzaiCode) {
                    //再付番エラー
                    $errorMessage = "自動付番した企業食材コード「{$beforeKigyoShokuzaiCode}」が他のユーザにより先に登録されました。\n";
                }
                $errorMessage .= "企業食材コードが使用コード最大値まで使用されています。自動付番出来ません。\n";
                $errorMessage .= "食材登録ルールを見直してください。";
            }
            if ($autoKigyoShokuzaiCode <= $shokuzaiRuleMaster->get("使用コード範囲開始")) {
                //下限以下は下限値を付番
                $autoKigyoShokuzaiCode = $shokuzaiRuleMaster->get("使用コード範囲開始");
            }
        } else if ($shokuzaiRuleMaster->isAutoNumberPrefix()) {
            //桁数チェック
            if (strlen($gyoshaShokuzaiCode) > $shokuzaiRuleMaster->getShokuzaiCodeSuffixLength()) {
                $errorMessage = '仕入先食材コードを半角' . $shokuzaiRuleMaster->getShokuzaiCodeSuffixLength() . '文字以内で入力してください。';
            } else {
                //頭文字 + 業者食材コード で自動付番する
                $autoKigyoShokuzaiCode = $gyoshaShokuzaiCode;
                //範囲チェック
                if ($shokuzaiRuleMaster->isCodeRange()) {
                    if ($autoKigyoShokuzaiCode < $shokuzaiRuleMaster->get("使用コード範囲開始") || $autoKigyoShokuzaiCode > $shokuzaiRuleMaster->get("使用コード範囲終了")) {
                        //範囲外エラー
                        $errorMessage = '食材登録ルール設定の使用コード範囲外のコードが入力されています。';
                    }
                }
                if ($shokuzaiRuleMaster->isCodeRange()) {
                    $autoKigyoShokuzaiCode = str_pad($gyoshaShokuzaiCode, $shokuzaiRuleMaster->getShokuzaiCodeSuffixLength(), '0', STR_PAD_LEFT);
                }
            }
        }
        if ($errorMessage) {
            //付番エラー時は返却する付番値を空文字とする
            $autoKigyoShokuzaiCode = '';
        } else {
            //付番ＯＫの場合、頭文字を付加して自動付番完了
            $autoKigyoShokuzaiCode = $shokuzaiRuleMaster->getShokuzaiCodePrefix() . $autoKigyoShokuzaiCode;
        }
        return compact('shokuzaiRuleMaster', 'autoKigyoShokuzaiCode', 'errorMessage');
    }

    /**
     * 頭文字を除いた最終企業食材CDの取得処理。
     *
     * @param  string             $kigyoCode          企業CD
     * @param  ShokuzaiRuleMaster $shokuzaiRuleMaster 食材登録ルールマスタ
     * @return string 最終企業食材CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectLastKigyoShokuzaiCodeSuffix(string $kigyoCode, ShokuzaiRuleMaster $shokuzaiRuleMaster): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT MAX(SUBSTRING(WK_企業食材.[企業食材CD], :prefixLength, :suffixLength)) AS 現使用コード最大値
  FROM (SELECT [企業食材CD] FROM [M_企業食材] WITH(NOLOCK)
         WHERE [企業CD] = :kigyoCode_1
         UNION ALL
        SELECT [企業食材CD] FROM [TMP_M_業者企業食材_1次承認] WITH(NOLOCK)
         WHERE [企業CD] = :kigyoCode_2
       ) AS WK_企業食材
 WHERE WK_企業食材.[企業食材CD] BETWEEN :shokuzaiCodeFrom AND :shokuzaiCodeTo
   AND WK_企業食材.[企業食材CD] LIKE :shokuzaiCodePattern
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prefixLength', $shokuzaiRuleMaster->getShokuzaiCodePrefixLength() + 1);
        $stmt->bindIntValue('suffixLength', $shokuzaiRuleMaster->getShokuzaiCodeSuffixLength());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('shokuzaiCodeFrom', $shokuzaiRuleMaster->getShokuzaiCodeFrom());
        $stmt->bindStrValue('shokuzaiCodeTo', $shokuzaiRuleMaster->getShokuzaiCodeTo());
        $stmt->bindStrValue('shokuzaiCodePattern', $shokuzaiRuleMaster->getShokuzaiCodePattern());
        try {
            //SQL発行
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }
}
