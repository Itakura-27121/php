<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Master;

/**
 * 食材マスタ画面の処理フェーズ管理用アイテムクラス。
 * 処理フェーズ：「参照→入力→確認→完了」の、どこの段階かを表すのに利用する
 *
 * @category Item
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 */
class ShoriPhase
{
    /* 参照 */
    const REFER_PHASE = "0";
    /* 入力 */
    const INPUT_PHASE = "1";
    /* 確認 */
    const CONFIRM_PHASE = "2";
    /* 完了 */
    const COMPLETE_PHASE = "3";

    /* 現在の処理フェーズ */
    private $shoriPhase;

    /**
     * 処理フェーズの取得
     * @return string
     */
    public function getShoriPhase(): string
    {
        return $this->shoriPhase;
    }

    /**
     * 参照フェーズ であるかどうか
     * @return bool
     */
    public function isRefer(): bool
    {
        return $this->shoriPhase === self::REFER_PHASE;
    }

    /**
     * 現在の処理フェーズが 入力フェーズ であるかどうか
     * @return bool
     */
    public function isInput(): bool
    {
        return $this->shoriPhase === self::INPUT_PHASE;
    }

    /**
     * 現在の処理フェーズが 確認フェーズ であるかどうか
     * @return bool
     */
    public function isConfirm(): bool
    {
        return $this->shoriPhase === self::CONFIRM_PHASE;
    }

    /**
     * 現在の処理フェーズが 完了フェーズ であるかどうか
     * @return bool
     */
    public function isComplete(): bool
    {
        return $this->shoriPhase === self::COMPLETE_PHASE;
    }

    /**
     * 現在の処理フェーズが 未セット であるかどうか
     * @return bool
     */
    public function isEmpty(): bool
    {
        return $this->shoriPhase === '';
    }

    /**
     * @param string $shoriPhase 処理フェーズ
     */
    public function setShoriPhase(string $shoriPhase)
    {
        $this->shoriPhase = $shoriPhase;
    }

}