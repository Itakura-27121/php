<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item;

//PHPCore
use PDO;

//App\Common
use App\Common\Logger\AspitLogger;

/**
 * Aspit基盤コントローラー情報のインタフェース。
 *
 * データ受け渡し用。
 *
 * @category Item
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
interface AspitItem
{
    /**
     * 保持しているプログラムIDの返却。
     *
     * @return string 保持しているプログラムID。
     */
    public function getProgramId(): string;

    /**
     * 保持しているデータベースコネクションの返却。
     *
     * @param int $connectionNo 接続番号
     * @return \PDO 保持しているデータベースコネクション。
     */
    public function getConn(int $connectionNo = 0): PDO;

    /**
     * 保持しているロガーの返却。
     *
     * @return AspitLogger 保持しているロガー。
     */
    public function getLogger(): AspitLogger;

    /**
     * セッションオブジェクトの返却。
     *
     * @return AspitSession セッションオブジェクト。
     */
    public function getAspitSession(): AspitSession;
}
