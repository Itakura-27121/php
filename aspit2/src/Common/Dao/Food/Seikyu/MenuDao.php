<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Seikyu;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\AspitItem;

/**
 * メニュー管理用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class MenuDao extends BaseSeikyuDao
{
    //region 定数
    /** 請求書発行メニュー番号  */
    private const SEIKYU_HAKKOU_MENU_NO = 790;
    /** 請求書受取メニュー番号  */
    private const SEIKYU_UKETORI_MENU_NO = 791;
    //endregion

    /** 変数宣言  */
    //region 内部ロジック用のフィールド
    /** @var string ユーザID */
    private $userId;
    /** @var string 企業CD */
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
        $this->userId = $this->getAspitSession()->logonUserId();
        $this->kigyoCode = $this->getAspitSession()->workComCode();
    }

    //region 請求書システム発行モジュール判定
    /**
     * 請求書システム発行モジュールの有無を判定する処理
     *
     * @return boolean モジュールフラグ(権限無し:false  権限有り:true）
     */
    public function isHakkouModule(): bool
    {
        return $this->isModule(self::SEIKYU_HAKKOU_MENU_NO);
    }
    //endregion

    //region 請求書システム受取モジュール判定
    /**
     * 請求書システム受取モジュールの有無を判定する処理
     *
     * @return boolean モジュールフラグ(権限無し:false  権限有り:true）
     */
    public function isUketoriModule(): bool
    {
        return $this->isModule(self::SEIKYU_UKETORI_MENU_NO);
    }
    //endregion

    //region モジュール判定
    /**
     * モジュールの有無を判定する処理
     *
     * @param int $menuNo メニューNo
     * @return bool モジュールフラグ(権限無し:false  権限有り:true）
     */
    private function isModule(int $menuNo): bool
    {
        // セッションより企業CD等が取得できなかった場合
        if (!$this->kigyoCode && !$this->userId) {
            return false;
        }

        // SQL構築
        $sql = <<<SQL
            SELECT * FROM [dbo].[M_ﾒﾆｭｰ管理] WITH(NOLOCK)
            WHERE [M_ﾒﾆｭｰ管理].[企業CD] = :logonComCode
            AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = :logonUserId
            AND [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = :menuNo
        SQL;

        // プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindStrValue('logonComCode', $this->kigyoCode);
        $stmt->bindStrValue('logonUserId', $this->userId);
        $stmt->bindIntValue('menuNo', $menuNo);

        return $stmt->selectExistData();
    }
    //endregion
}