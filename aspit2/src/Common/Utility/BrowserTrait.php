<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//インポート

/**
 * ブラウザ判定ユーティリティ関数のトレイト。
 *
 * 基本的に、どうしても必要となるまで実装しない。
 *
 * @category Utility
 */
trait BrowserTrait
{
    /**
     * ブラウザがEdgeかどうか判定する。
     *
     * @return bool Edgeの場合true。
     */
    public function isEdge(): bool
    {
        return strContains(env('HTTP_USER_AGENT'), 'Edge');
    }
}
