<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View\Helper;

//インポート
use App\Common\Item\PagingItem;
use Cake\View\Helper;
use Cake\View\Helper\FormHelper;
use Cake\View\Helper\HtmlHelper;
use Cake\View\Helper\UrlHelper;


/**
 * ASPIT用のページネーション用ヘルパー。
 *
 * @property FormHelper $Form
 * @property HtmlHelper $Html
 * @property UrlHelper  $Url
 * @category Helper
 * @version  Rev 17.11.22 No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.6   No.18_009 分類別仕入実績スマホ対応 createForSmartphone()を追加 by 吉村
 * @version  Rev 19.4.25  No.18_044 食材別出荷入力の機能追加(s-858) create()に第４引数$forceを追加 by 吉村
 * @version  Rev 24.7.23  V2A9-856 iOS17・Android13対応（s-1248）createMini()のclassに細工 by 吉村
 */
class AspitPaginatorHelper extends Helper
{
    /** 参照ヘルパー */
    public $helpers = ['Html', 'Form'];

    /**
     * 「先頭ページ」、「前ページ」、「ページ指定」、「次ページ」、「最終ページ」、「表示件数変更」の作成処理。
     *
     * @param PagingItem $data                      ページネーション用のデータ。
     * @param string     $idPrefix                  idプレフィックス。
     * @param string     $toggleCheckboxTitlePrefix 全選択title属性プレフィックス（省略時・空文字指定時、は全選択・全選択解除の出力なし。半角スペース指定時は出力）。
     * @param bool       $force                     通常は件数0の場合何も出力しないが、「$force = true」の場合は出力する。
     * @return string HTML文字列。
     */
    public function create(PagingItem $data, string $idPrefix = '', string $toggleCheckboxTitlePrefix = '', bool $force = false): string
    {
        $html = '';
        if ($data->total > 0 || $force) {
            $html .= '<div class="flexbox-flex-start">' . PHP_EOL;
            if ($toggleCheckboxTitlePrefix !== '') {
                $html .= '    ' . $this->toggle_checkbox_on($toggleCheckboxTitlePrefix, $idPrefix);
                $html .= '    ' . $this->toggle_checkbox_off($toggleCheckboxTitlePrefix, $idPrefix);
            }
            $html .= '    ' . $this->first($data, $idPrefix) . PHP_EOL;
            $html .= '    ' . $this->prev($data, $idPrefix) . PHP_EOL;
            $html .= '    <div class="pagination-page">' . PHP_EOL;
            $html .= '        ' . $this->page($data, $idPrefix) . PHP_EOL;
            $html .= '        ' . $this->total($data, $idPrefix) . PHP_EOL;
            $html .= '    </div>' . PHP_EOL;
            $html .= '    ' . $this->next($data, $idPrefix) . PHP_EOL;
            $html .= '    ' . $this->last($data, $idPrefix) . PHP_EOL;
            $html .= '</div>' . PHP_EOL;
            $html .= '<div class="flexbox-flex-end">' . PHP_EOL;
            $html .= '    <div class="pagination-limit">' . PHP_EOL;
            $html .= '        ' . $this->limit($data, $idPrefix) . PHP_EOL;
            $html .= '    </div>' . PHP_EOL;
            $html .= '</div>' . PHP_EOL;
        }
        return $html;
    }

    /**
     * 「先頭ページ」、「前ページ」、「ページ指定」、「次ページ」、「最終ページ」の作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function createMini(PagingItem $data, string $idPrefix = ''): string
    {
        $html = '';
        if ($data->total > 0) {
            $html .= '<div class="flexbox-flex-start">' . PHP_EOL;
            $html .= '    ' . $this->first($data, $idPrefix) . PHP_EOL;
            $html .= '    ' . $this->prev($data, $idPrefix) . PHP_EOL;
            $html .= '    <div class="pagination-page' . ($data->maxpage == 1 ? ' single' : '') . '">' . PHP_EOL;
            $html .= '        ' . $this->page($data, $idPrefix) . PHP_EOL;
            $html .= '        ' . $this->total($data, $idPrefix) . PHP_EOL;
            $html .= '    </div>' . PHP_EOL;
            $html .= '    ' . $this->next($data, $idPrefix) . PHP_EOL;
            $html .= '    ' . $this->last($data, $idPrefix) . PHP_EOL;
            $html .= '</div>' . PHP_EOL;
            $html .= '<input type="hidden" name="limit" value="' . h($data->limit) . '">';
        }
        return $html;
    }

    /**
     * 「前ページ」、「ページ指定」、「次ページ」の作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function createForSmartphone(PagingItem $data, string $idPrefix = ''): string
    {
        $html = '';
        if ($data->total > 0) {
            $idPrev = $idPrefix . 'prev';
            $idPage = $idPrefix . 'page';
            $idNext = $idPrefix . 'next';
            $classPrev = 'pagination-button text-button';
            $classNext = 'pagination-button text-button';
            if ($data->page <= 1) {
                $classPrev .= ' visibility-hidden';
            }
            if ($data->page >= $data->maxpage) {
                $classNext .= ' visibility-hidden';
            }
            $options = range(0, $data->maxpage);
            unset($options[0]);
            $options = array_map(function ($value) use ($data) {
                return $value . ' / ' . $data->maxpage . 'ページ';
            }, $options);
            $attributes = ['class' => 'numeric-4', 'name' => 'page', 'id' => $idPage, 'val' => $data->page];

            $html .= '<div id="' . $idPrev . '" class="' . $classPrev . '"><span class="pagination-symbol-prev"></span></div>' . PHP_EOL;
            $html .= '<div class="pagination-page">' . PHP_EOL;
            $html .= '    ' . $this->Form->select('page', $options, $attributes) . PHP_EOL;
            $html .= '</div>' . PHP_EOL;
            $html .= '<div id="' . $idNext . '" class="' . $classNext . '"><span class="pagination-symbol-next"></span></div>' . PHP_EOL;
            $html .= '<input type="hidden" name="limit" value="' . h($data->limit) . '">';
        }
        return $html;
    }

    /**
     * 「？？？全選択」<img>タグの作成処理。
     *
     * @param string $titlePrefix title属性プレフィックス。
     * @param string $idPrefix    idプレフィックス。
     * @return string HTML文字列。
     */
    public function toggle_checkbox_on(string $titlePrefix = '', string $idPrefix = ''): string
    {
        $id = $idPrefix . 'toggleOn';
        $text = $titlePrefix . '全選択';
        return '<div id="' . $id . '" class="toggle-checkbox-button text-button">' . $text . '</div>';
    }

    /**
     * 「？？？全選択解除」<img>タグの作成処理。
     *
     * @param string $titlePrefix title属性プレフィックス。
     * @param string $idPrefix    idプレフィックス。
     * @return string HTML文字列。
     */
    public function toggle_checkbox_off(string $titlePrefix = '', string $idPrefix = ''): string
    {
        $id = $idPrefix . 'toggleOff';
        $text = $titlePrefix . '全選択解除';
        return '<div id="' . $id . '" class="toggle-checkbox-button text-button">' . $text . '</div>';
    }

    /**
     * 「先頭ページに戻る」<img>タグの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function first(PagingItem $data, string $idPrefix = ''): string
    {
        if ($data->page > 1) {
            $id = $idPrefix . 'first';
            return '<div id="' . $id . '" class="pagination-button text-button">|<span class="pagination-symbol-prev"></span></div>';
        } else {
            return '';
        }
    }

    /**
     * 「前ページに戻る」<img>タグの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function prev(PagingItem $data, string $idPrefix = ''): string
    {
        if ($data->page > 1) {
            $id = $idPrefix . 'prev';
            return '<div id="' . $id . '" class="pagination-button text-button"><span class="pagination-symbol-prev"></span></div>';
        } else {
            return '';
        }
    }

    /**
     * 「ページ指定」<select>タグの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function page(PagingItem $data, string $idPrefix = ''): string
    {
        $id = $idPrefix . 'page';
        $options = range(0, $data->maxpage);
        unset($options[0]);
        $attributes = ['class' => 'numeric-4', 'name' => 'page', 'val' => $data->page];
        if ($idPrefix !== '') {
            $attributes['id'] = $id;
        }

        $select = $this->Form->select('page', $options, $attributes);
        $label = /** @lang text */
            ' /<label for="' . $id . '">' . $data->maxpage . 'ページ</label>';
        return $select . $label;
    }

    /**
     * 全件数テキストの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function total(PagingItem $data, string $idPrefix = ''): string
    {
        $id = $idPrefix . 'totalCount';
        return '<label id="' . $id . '">（' . $data->total . '件）</label>';
    }

    /**
     * 「次ページに進む」<img>タグの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function next(PagingItem $data, string $idPrefix = ''): string
    {
        if ($data->page < $data->maxpage) {
            $id = $idPrefix . 'next';
            return '<div id="' . $id . '" class="pagination-button text-button"><span class="pagination-symbol-next"></span></div>';
        } else {
            return '';
        }
    }

    /**
     * 「最終ページに進む」<img>タグの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function last(PagingItem $data, string $idPrefix = ''): string
    {
        if ($data->page < $data->maxpage) {
            $id = $idPrefix . 'last';
            return '<div id="' . $id . '" class="pagination-button text-button"><span class="pagination-symbol-next"></span>|</div>';
        } else {
            return '';
        }
    }

    /**
     * 「表示件数変更」<select>タグの作成処理。
     *
     * @param PagingItem $data     ページネーション用のデータ。
     * @param string     $idPrefix idプレフィックス。
     * @return string HTML文字列。
     */
    public function limit(PagingItem $data, string $idPrefix = ''): string
    {
        $options = [];
        foreach ($data->limitList as $value) {
            $value = (string)$value;
            $options[$value] = $value;
        }
        $attributes = ['class' => 'numeric-4', 'name' => 'limit', 'val' => $data->limit];
        if ($idPrefix !== '') {
            $attributes['id'] = $idPrefix . 'limit';
        }
        return '表示件数 ' . $this->Form->select('limit', $options, $attributes) . ' 件';
    }
}
