<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food;

//インポート
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;

/**
 * テーブル参照下限日付のアイテムクラス。
 *
 * @category Item
 * @version  Rev 18.7.31  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760)・新規作成 by 吉村
 */
class ReferLimitDate
{
    //region getLimitText用の定数
    /** 年度 */
    const NENDO = 1;
    /** 月度 */
    const GETSUDO = 2;
    /** 日付 */
    const DATE = 4;
    //endregion

    //region フィールド
    /** @var string 下限日付（yyyy/MM/dd形式文字列） */
    private $limitDate;
    /** @var string 下限月度（yyyy/MM形式文字列） */
    private $limitGetsudo;
    /** @var string 下限年度（yyyy形式文字列） */
    private $limitNendo;
    //endregion

    //region コンストラクタ
    /**
     * コンストラクタ。
     *
     * @param string $limitDate   下限日付（yyyy/MM/dd形式文字列）
     * @param string $shimeMonth  締月（決算月・1～12）。
     * @param string $shimeDay    締日（決算日・1～28:指定日、99:月末日）。
     * @param string $nendoFlag   年度フラグ（0:開始年 1:終了年）。
     * @param string $getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     */
    public function __construct(string $limitDate, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag)
    {
        if ($limitDate) {
            $this->limitDate = $limitDate;
            //下限月度を取得
            $this->limitGetsudo = $this->getGetsudo($limitDate, $shimeDay, $getsudoFlag);
            //下限年度を取得
            $this->limitNendo = $this->getNendoByDate($limitDate, $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
            //下限年度の年度開始日 < 開始日の場合、下限年度に＋１年
            $nendoDate = $this->getNendoDateByNendo($this->limitNendo, $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
            if ($nendoDate['from'] < $limitDate) {
                $this->limitNendo = (string)((int)$this->limitNendo + 1);
            }
        } else {
            $this->limitDate = '';
            $this->limitGetsudo = '';
            $this->limitNendo = '';
        }
    }
    //endregion

    //region アクセサメソッド
    /**
     * @return string 下限日付（yyyy/MM/dd形式文字列）
     */
    public function getLimitDate(): string
    {
        return $this->limitDate;
    }

    /**
     * @return string 下限月度（yyyy/MM形式文字列）
     */
    public function getLimitGetsudo(): string
    {
        return $this->limitGetsudo;
    }

    /**
     * @return string 下限年度（yyyy形式文字列）
     */
    public function getLimitNendo(): string
    {
        return $this->limitNendo;
    }

    /**
     * 参照下限期間表示用テキストの取得（※下限なしの場合空文字）
     *
     * @param int $type 1:年度のみ、2:月度のみ、3:年度＋月度、4:日のみ、5:年度＋日、6:月度＋日、その他:全部
     * @return string 参照下限期間表示用テキスト
     */
    public function getLimitText(int $type = 0): string
    {
        if ($this->limitNendo && $this->limitGetsudo && $this->limitDate) {
            switch ($type) {
                case self::NENDO:
                    return "年度：{$this->limitNendo}以降のデータが参照可能です。";
                case self::GETSUDO:
                    return "月度：{$this->limitGetsudo}以降のデータが参照可能です。";
                case self::NENDO + self::GETSUDO:
                    return "年度：{$this->limitNendo}、月度：{$this->limitGetsudo}以降のデータが参照可能です。";
                case self::DATE:
                    return "日：{$this->limitDate}以降のデータが参照可能です。";
                case self::NENDO + self::DATE:
                    return "年度：{$this->limitNendo}、日：{$this->limitDate}以降のデータが参照可能です。";
                case self::GETSUDO + self::DATE:
                    return "月度：{$this->limitGetsudo}、日：{$this->limitDate}以降のデータが参照可能です。";
                default:
                    return "年度：{$this->limitNendo}、月度：{$this->limitGetsudo}、日：{$this->limitDate}以降のデータが参照可能です。";
            }
        } else {
            return '';
        }
    }
    //endregion

    //getGetsudo()とgetGetsudoDate()とgetGetsudoDateByDate()を追加
    use GetsudoTrait;
    //getNendoByDate()とgetNendoByGetsudo()とgetNendoGetsudoByNendo()とgetNendoDateByNendo()を追加
    use NendoTrait;
}