<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu\Item;

use App\Common\Item\AspitSession;
use App\Common\Logger\AspitLogger;
use App\Controller\{
    BaseAspitController, Food\Hacchu\Thf020Controller
};
use PDO;

/**
 * 「発注入力」画面のログ出力用アイテム。
 *
 * @category Item
 * @version  Rev 18.5.15   No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 */
class Thf020ItemForLogger extends BaseAspitController
{
    /** @var Thf020Controller コントローラ。 */
    private $thf020Controller;

    /**
     * コントローラをセットする。
     *
     * @param $controller
     */
    public function setThf020Controller(Thf020Controller $controller)
    {
        $this->thf020Controller = $controller;
    }

    /**
     * 出力ログファイル名を返却
     */
    public function getProgramId(): string
    {
        return 'Thf020_php';
    }

    /**
     * 保持しているデータベースコネクションの返却。
     *
     * @param int $connectionNo 接続番号
     * @return PDO 保持しているデータベースコネクション。
     */
    public function getConn(int $connectionNo = 0): PDO
    {
        return $this->thf020Controller->getConn($connectionNo);
    }

    /**
     * セッションオブジェクトの返却。
     *
     * @return AspitSession セッションオブジェクト。
     */
    public function getAspitSession(): AspitSession
    {
        return $this->thf020Controller->getAspitSession();
    }

    /**
     * 保持しているロガーの返却。
     *
     * @return AspitLogger 保持しているロガー。
     */
    public function getLogger(): AspitLogger
    {
        return $this->thf020Controller->getLogger();
    }
}
