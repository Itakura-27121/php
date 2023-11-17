<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View\Helper;

//インポート
use Cake\View\Helper;
use Cake\View\Helper\FormHelper;
use Cake\View\Helper\HtmlHelper;
use Cake\View\Helper\UrlHelper;

/**
 * ASPIT業務共通部品としてのヘルパー
 *
 * @property FormHelper $Form
 * @property HtmlHelper $Html
 * @property UrlHelper  $Url
 * @category Helper
 * @version  Rev 18.1.15  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.11  No.17_016 売上データアップロード(s-582) requiredIcon()の追加 by 吉村
 * @version  Rev 18.7.27  No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) pdfIcon()に'gray'オプションを追加 by 吉村
 * @version  Rev 18.9.14  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) fileIcon()の追加 by 吉村
 * @version  Rev 18.9.26  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) requiredIcon()に'white'オプションを追加 by 吉村
 * @version  Rev 18.11.1  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) toggleIcons()、toggleIconOn()、toggleIconOff()の追加 by 吉村
 * @version  Rev 18.11.15 No.17_016 売上データアップロード(s-582) folderIcon()、crossMarkIcon()、fileSelectButton()、fileCancelButton()の追加 by 吉村
 * @version  Rev 18.12.4  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) nengetsu()、nengappi()のclassを修正、"nengappi-divider"の追加 by 吉村
 * @version  Rev 18.12.6  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) cautionIcon()、questionIcon()を追加 by 吉村
 * @version  Rev 18.12.12 No.17_001 勤怠大改修PJ_1次（s-682） cautionIcon()差し替え by 吉村み
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) file()を追加 by 吉村
 * @version  Rev 19.1.17  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) toggleTriangleIcons()、toggleTriangleIconOn()、toggleTriangleIconOff()、loadingWaitIcon()を追加 by 吉村
 * @version  Rev 19.1.31  No.17_088 勤怠大改修PJ_2次（s-682） cautionIcon()、questionIcon()に引数を追加 by 吉村
 * @version  Rev 19.5.15  No.18_044 食材別出荷入力の機能追加(s-858) questionIcon(['gray'=>true])を実装 by 吉村
 * @version  Rev 19.5.30  No.18_015 軽減税率対応 calendarIcon()を追加 by 吉村
 * @version  Rev 19.6.21  No.18_015 軽減税率対応 hiddenNengappi()を追加、及び、calendarIcon()の内部実装を修正 by 吉村
 * @version  Rev 19.12.9  No.19_017 警告機能追加(s-939、s-1006) toggleTriangleIcons()が未使用だったため・三角形開閉ボタンとして流用 by 吉村
 * @version  Rev 20.1.22  No.19_017 警告機能追加(s-939、s-1006) questionIcon(['type' => 'white'])を実装 by 吉村
 * @version  Rev 23.9.28  V2A9-98 食の安心情報サービス　リニューアル（s-1162） fdbImage()、fdbImageKigyo()を追加 by 吉村
 */
class AspitFoodHelper extends Helper
{
    /** 参照ヘルパー */
    public $helpers = ['Form', 'Html', 'Url'];

    //region アイコン画像表示関連

    /**
     * 虫眼鏡アイコンの<img>タグの作成処理
     *
     * @return string HTML文字列。
     */
    public function loupeIcon(): string
    {
        $options = ['class' => 'image-icon'];
        return $this->Html->image('icon/parts_loupe.png', $options);
    }

    /**
     * リセットボタン用アイコンの<img>タグの作成処理
     *
     * @return string HTML文字列。
     */
    public function resetIcon(): string
    {
        $options = ['class' => 'image-icon'];
        return $this->Html->image('icon/parts_return.png', $options);
    }

    /**
     * 注意「！」アイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function cautionIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon'];
        return $this->Html->image('icon/construction.png', $options);
    }

    /**
     * 質問「？」アイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function questionIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon', 'gray' => false, 'red' => false, 'type' => 'red'];
        if ($options['gray']) {
            $options['type'] = 'gray';
        }
        if ($options['red']) {
            $options['type'] = 'red';
        }
        switch ($options['type']) {
            case 'gray':
            case 'gray_gray_white':
                //・グレー版（文字色:グレー・枠線:グレー・背景:白）
                $path = 'icon/parts_question_gray.png';
                break;
            case 'white':
            case 'red_gray_white':
                //・白版（文字色:赤・枠線:グレー・背景:白）
                $path = 'icon/parts_question_red_gray_white.png';
                break;
            case 'red':
            case 'white_red_red':
            default:
                //・赤版（通常版）（文字色:白・枠線:赤・背景:赤）
                $path = 'icon/parts_question_red.png';
                break;
        }
        return $this->Html->image($path, $options);
    }

    /**
     * 開閉ボタン用アイコンの<img>タグの作成処理
     *
     * 初期非表示で両方HTML出力する。
     *
     * @param string $idPrefix idのプリフィックス。
     * @param array  $options  HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function toggleIcons(string $idPrefix, array $options = []): string
    {
        $optionsOn = $options + ['class' => 'image-icon display-none'];
        $optionsOff = $options + ['class' => 'image-icon display-none'];
        $optionsOn['id'] = $idPrefix . '_on';
        $optionsOff['id'] = $idPrefix . '_off';
        return $this->toggleIconOn($optionsOn) . $this->toggleIconOff($optionsOff);
    }

    /**
     * 開閉ボタン用（開）アイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function toggleIconOn(array $options = []): string
    {
        $options += ['class' => 'image-icon'];
        return $this->Html->image('icon/toggle_on.png', $options);
    }

    /**
     * 開閉ボタン用（閉）アイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function toggleIconOff(array $options = []): string
    {
        $options += ['class' => 'image-icon'];
        return $this->Html->image('icon/toggle_off.png', $options);
    }

    /**
     * 開閉ボタン用三角形アイコン[▲][▼]の作成処理
     *
     * 初期非表示で両方HTML出力する。
     *
     * @param string $idPrefix idのプリフィックス。
     * @return string HTML文字列。
     */
    public function toggleTriangleIcons(string $idPrefix): string
    {
        return $this->toggleTriangleIconOn($idPrefix) . $this->toggleTriangleIconOff($idPrefix);
    }

    /**
     * 開閉ボタン用三角形（開）アイコン[▲]の作成処理
     *
     * 初期非表示でHTML出力する。
     *
     * @param string $idPrefix idのプリフィックス。
     * @param bool   $show     初期表示する場合true。
     * @return string HTML文字列。
     */
    public function toggleTriangleIconOn(string $idPrefix, bool $show = false): string
    {
        $class = 'text-button toggle-triangle-icon toggle-triangle-icon-on toggle-symbol';
        if (!$show) {
            $class .= ' display-none';
        }
        $id = $idPrefix . '_on';
        return <<<HTML
<div class="$class" id="$id">▲</div>
HTML;
    }

    /**
     * 開閉ボタン用三角形（閉）アイコン[▼]の作成処理
     *
     * 初期非表示でHTML出力する。
     *
     * @param string $idPrefix idのプリフィックス。
     * @param bool   $show     初期表示する場合true。
     * @return string HTML文字列。
     */
    public function toggleTriangleIconOff(string $idPrefix, bool $show = false): string
    {
        $class = 'text-button toggle-triangle-icon toggle-triangle-icon-off toggle-symbol';
        if (!$show) {
            $class .= ' display-none';
        }
        $id = $idPrefix . '_off';
        return <<<HTML
<div class="$class" id="$id">▼</div>
HTML;
    }

    /**
     * 必須アイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。['white' => true]を渡すと白背景のアイコンを出力。
     * @return string HTML文字列。
     */
    public function requiredIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon', 'white' => false];
        $path = 'icon/required.png';
        if ($options['white']) {
            $path = 'icon/required_white.png';
        }
        return $this->Html->image($path, $options);
    }

    /**
     * ファイルアイコンの<img>タグの作成処理
     *
     * @return string HTML文字列。
     */
    public function fileIcon(): string
    {
        $options = ['class' => 'image-icon'];
        return $this->Html->image('icon/file.png', $options);
    }

    /**
     * PDFアイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。['gray' => true]を渡すとグレーアイコンを出力。
     * @return string HTML文字列。
     */
    public function pdfIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon-resize', 'gray' => false];
        if (!strContains($options['class'], 'image-icon-resize')) {
            $options['class'] .= ' image-icon-resize';
        }
        $path = 'icon/pdf.png';
        if ($options['gray']) {
            $path = 'icon/pdf_gray.png';
        }
        return $this->Html->image($path, $options);
    }

    /**
     * CSVアイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function csvIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon-resize'];
        if (!strContains($options['class'], 'image-icon-resize')) {
            $options['class'] .= ' image-icon-resize';
        }
        return $this->Html->image('icon/csv.png', $options);
    }

    /**
     * フォルダアイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function folderIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon-resize'];
        if (!strContains($options['class'], 'image-icon-resize')) {
            $options['class'] .= ' image-icon-resize';
        }
        return $this->Html->image('icon/folder.png', $options);
    }

    /**
     * バツ印アイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function crossMarkIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon-resize'];
        if (!strContains($options['class'], 'image-icon-resize')) {
            $options['class'] .= ' image-icon-resize';
        }
        return $this->Html->image('icon/crossMark.png', $options);
    }

    /**
     * 待ち合わせアイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function loadingWaitIcon(array $options = []): string
    {
        return $this->Html->image('icon/LoadingWait.gif', $options);
    }

    /**
     * カレンダーアイコンの<img>タグの作成処理
     *
     * @param string $fieldPrefix フィールド名プレフィックス。
     * @param bool   $on          通常のカレンダーアイコンの場合trueまたは省略、使用不可状態のカレンダーアイコンの場合false
     * @param bool   $show        表示状態で作成する場合trueまたは省略。非表示にする場合false。
     * @param string $title       タイトル。省略時は「カレンダーを表示します」。$on=falseの場合は無効。
     * @return string HTML文字列。
     */
    public function calendarIcon(string $fieldPrefix, bool $on = true, bool $show = true, string $title = 'カレンダーを表示します'): string
    {
        $options = [];
        if ($on) {
            $path = 'icon/parts_cal_red.png';
            $options['id'] = 'img_' . $fieldPrefix . '_calender';
            $options['data-field-prefix'] = $fieldPrefix;
            if ($show) {
                $options['class'] = 'image-button image-calender';
            } else {
                $options['class'] = 'image-button image-calender display-none';
            }
            $options['title'] = $title;
            $options['alt'] = $title;
        } else {
            $path = 'icon/parts_cal_gl.png';
            $options['id'] = 'img_' . $fieldPrefix . '_calender_off';
            if ($show) {
                $options['class'] = 'image-calender';
            } else {
                $options['class'] = 'image-calender display-none';
            }
            $options['title'] = '';
            $options['alt'] = '';
        }

        return $this->Html->image($path, $options);
    }

    /**
     * 画面の上部にスクロール用アイコンの<img>タグの作成処理
     *
     * @return string HTML文字列。
     */
    public function pageTop(): string
    {
        return $this->Html->image('icon/pageTop.png', ['id' => 'idScrollBlock', 'title' => '画面の上部にスクロール']);
    }
    //endregion

    //region ボタンの生成関連
    /**
     * アップロード画面用のファイル選択ボタン<div>生成処理
     *
     * @param string $id      <div>のid
     * @param string $classes <div>のclass。未指定時は'text-button file-select-button'。
     * @return string HTML文字列。
     */
    public function fileSelectButton(string $id, string $classes = 'text-button file-select-button'): string
    {
        $folderIcon = $this->folderIcon();
        return "<div class=\"$classes\" id=\"$id\">参照$folderIcon</div>";
    }

    /**
     * アップロード画面用のファイル選択解除ボタン<div>生成処理
     *
     * @param string $id      <div>のid
     * @param string $classes <div>のclass。未指定時は'text-button file-cancel-button display-none'。
     * @return string HTML文字列。
     */
    public function fileCancelButton(string $id, string $classes = 'text-button file-cancel-button display-none'): string
    {
        $crossMarkIcon = $this->crossMarkIcon();
        return "<div class=\"$classes\" id=\"$id\">$crossMarkIcon</div>";
    }
    //endregion

    //region フォーム要素系タグの生成関連

    /**
     * <form>開始タグの作成処理。
     *
     * @param mixed $context コンテキスト。
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function formCreate($context = null, array $options = []): string
    {
        $append = '<div class="display-none"><input type="text" name="aspitDummy"></div>';
        return $this->Form->create($context, $options) . $append;
    }

    /**
     * <form>終了タグの作成処理。
     *
     * @param array $secureAttributes
     * @return string HTML文字列。
     */
    public function formEnd(array $secureAttributes = []): string
    {
        return $this->Form->end($secureAttributes);
    }

    /**
     * 年月の<select>タグの作成処理
     *
     * @param string $fieldPrefix   フィールド名プレフィックス。
     * @param int    $minYear       年最小値。
     * @param int    $maxYear       年最大値。
     * @param string $defaultValue  初期選択値（yyyy/MM/dd形式）。
     * @param array  $attributes    HTML 属性等のオプション配列。
     *                              ['prependBlank' =>'先頭に空白を追加する場合true',
     *                              'unlimitedYear' =>'年をテキストボックスにする場合true',
     *                              'getsudo'       =>'ラベルを「月」ではなく「月度」にする場合true',
     *                              'disabled'      =>'編集不可にする場合true',
     *                              ]
     * @return string HTML文字列。
     */
    public function nengetsu(string $fieldPrefix, int $minYear, int $maxYear, string $defaultValue, array $attributes = []): string
    {
        $fieldPrefix = h($fieldPrefix);
        $attributes += ['prependBlank' => FALSE, 'unlimitedYear' => FALSE, 'getsudo' => FALSE, 'disabled' => FALSE, 'class' => ''];
        $prependBlank = (bool)$attributes['prependBlank'];
        $unlimitedYear = (bool)$attributes['unlimitedYear'];
        $getsudo = (bool)$attributes['getsudo'];
        $disabled = (bool)$attributes['disabled'];
        unset($attributes['prependBlank']);
        unset($attributes['unlimitedYear']);
        if (!$disabled) {
            unset($attributes['disabled']);
        }

        //年
        $attributesYear = $attributes;
        $attributesYear['id'] = $fieldPrefix . '_Y';
        if (strlen($defaultValue) >= 4) {
            $attributesYear += ['value' => substr($defaultValue, 0, 4)];
        }
        $attributesYear['class'] = ($attributesYear['class'] ? $attributesYear['class'] . ' numeric-4 nengappi-year' : 'numeric-4 nengappi-year');
        if ($unlimitedYear) {
            $attributesYear['maxLength'] = '4';
            $year = $this->Form->text($fieldPrefix . '_Y', $attributesYear);
        } else {
            $func = function ($value) {
                return sprintf('%04d', $value);
            };
            $values = range($minYear, $maxYear);
            $keys = array_map($func, $values);
            if ($prependBlank) {
                array_unshift($keys, '');
                array_unshift($values, '');
            }
            $options = array_combine($keys, $values);
            $year = $this->Form->select($fieldPrefix . '_Y', $options, $attributesYear);
        }
        $year .= ' 年 ';

        //月
        $attributesMonth = $attributes;
        $attributesMonth['id'] = $fieldPrefix . '_M';
        if (strlen($defaultValue) >= 7) {
            $attributesMonth += ['value' => substr($defaultValue, 5, 2)];
        }
        $attributesMonth['class'] = ($attributesMonth['class'] ? $attributesMonth['class'] . ' numeric-2 nengappi-month' : 'numeric-2 nengappi-month');
        $func = function ($value) {
            return sprintf('%02d', $value);
        };
        $values = range(1, 12);
        $keys = array_map($func, $values);
        if ($prependBlank) {
            array_unshift($keys, '');
            array_unshift($values, '');
        }
        $options = array_combine($keys, $values);
        $month = $this->Form->select($fieldPrefix . '_M', $options, $attributesMonth);
        if ($getsudo) {
            $month .= ' 月度 ';
        } else {
            $month .= ' 月 ';
        }

        //年月
        $nengetsu = $this->Form->hidden($fieldPrefix, ['class' => 'aspit-nengetsu']);

        return $year . $month . $nengetsu;
    }

    /**
     * 年月日の<select>タグ、<img>タグの作成処理
     *
     * @param string $fieldPrefix   フィールド名プレフィックス。
     * @param int    $minYear       年最小値。
     * @param int    $maxYear       年最大値。
     * @param string $defaultValue  初期選択値（yyyy/MM/dd形式）。
     * @param array  $attributes    HTML 属性等のオプション配列。
     *                              ['prependBlank' =>'先頭に空白を追加する場合true',
     *                              'unlimitedYear' =>'年をテキストボックスにする場合true',
     *                              'withoutWeek'   =>'曜日無しにする場合true',
     *                              'disabled'      =>'編集不可にする場合true',
     *                              ]
     * @return string HTML文字列。
     */
    public function nengappi(string $fieldPrefix, int $minYear, int $maxYear, string $defaultValue, array $attributes = []): string
    {
        $fieldPrefix = h($fieldPrefix);
        $attributes += ['prependBlank' => FALSE, 'unlimitedYear' => FALSE, 'withoutWeek' => FALSE, 'disabled' => FALSE, 'class' => ''];
        $prependBlank = (bool)$attributes['prependBlank'];
        $unlimitedYear = (bool)$attributes['unlimitedYear'];
        $withoutWeek = (bool)$attributes['withoutWeek'];
        $disabled = (bool)$attributes['disabled'];
        unset($attributes['prependBlank']);
        unset($attributes['unlimitedYear']);
        unset($attributes['withoutWeek']);
        if (!$disabled) {
            unset($attributes['disabled']);
        }

        //年
        $attributesYear = $attributes;
        $attributesYear['id'] = $fieldPrefix . '_Y';
        if (strlen($defaultValue) >= 4) {
            $attributesYear += ['value' => substr($defaultValue, 0, 4)];
        }
        $attributesYear['class'] = ($attributesYear['class'] ? $attributesYear['class'] . ' numeric-4 nengappi-year' : 'numeric-4 nengappi-year');
        if ($unlimitedYear) {
            $attributesYear['maxLength'] = '4';
            $year = $this->Form->text($fieldPrefix . '_Y', $attributesYear);
        } else {
            $func = function ($value) {
                return sprintf('%04d', $value);
            };
            $values = range($minYear, $maxYear);
            $keys = array_map($func, $values);
            if ($prependBlank) {
                array_unshift($keys, '');
                array_unshift($values, '');
            }
            $options = array_combine($keys, $values);
            $year = $this->Form->select($fieldPrefix . '_Y', $options, $attributesYear);
        }

        //月
        $attributesMonth = $attributes;
        $attributesMonth['id'] = $fieldPrefix . '_M';
        if (strlen($defaultValue) >= 7) {
            $attributesMonth += ['value' => substr($defaultValue, 5, 2)];
        }
        $attributesMonth['class'] = ($attributesMonth['class'] ? $attributesMonth['class'] . ' numeric-2 nengappi-month' : 'numeric-2 nengappi-month');
        $func = function ($value) {
            return sprintf('%02d', $value);
        };
        $values = range(1, 12);
        $keys = array_map($func, $values);
        if ($prependBlank) {
            array_unshift($keys, '');
            array_unshift($values, '');
        }
        $options = array_combine($keys, $values);
        $month = $this->Form->select($fieldPrefix . '_M', $options, $attributesMonth);

        //日
        $attributesDay = $attributes;
        $attributesDay['id'] = $fieldPrefix . '_D';
        if (strlen($defaultValue) >= 10) {
            $attributesDay += ['value' => substr($defaultValue, 8, 2)];
        }
        $attributesDay['class'] = ($attributesDay['class'] ? $attributesDay['class'] . ' numeric-2 nengappi-day' : 'numeric-2 nengappi-day');
        $values = range(1, 31);
        $keys = array_map($func, $values);
        if ($prependBlank) {
            array_unshift($keys, '');
            array_unshift($values, '');
        }
        $options = array_combine($keys, $values);
        $day = $this->Form->select($fieldPrefix . '_D', $options, $attributesDay);

        //曜日
        if ($withoutWeek) {
            $week = '';
        } else {
            $week = '<span id="' . $fieldPrefix . '_W">　</span>';
        }

        //カレンダー
        $calendar = $this->calendarIcon($fieldPrefix);
        $calendar .= $this->calendarIcon($fieldPrefix, false, false);

        //年月日
        $nengappi = $this->Form->hidden($fieldPrefix, ['class' => 'aspit-nengappi']);

        return $year . ' 年 ' . $month . ' 月 <span class="nengappi-divider"></span>' . $day . ' 日 ' . $week . $calendar . $nengappi;
    }

    /**
     * 年月日の<input type=hidden>タグ、<img>タグの作成処理
     *
     * @param string $fieldPrefix  フィールド名プレフィックス。
     * @param string $defaultValue 初期値。
     * @param array  $attributes   HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function hiddenNengappi(string $fieldPrefix, string $defaultValue, array $attributes = []): string
    {
        $attributes['val'] = $defaultValue;
        return $this->calendarIcon($fieldPrefix) . $this->hidden($fieldPrefix, $attributes);
    }

    /**
     * 数値のみの<select>タグの作成処理
     *
     * @param string $fieldName  フィールド名。
     * @param array  $numberlist 数値リスト配列。
     * @param array  $attributes HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function numberselect(string $fieldName, array $numberlist, array $attributes = []): string
    {
        $options = [];
        $len = 0;
        foreach ($numberlist as $value) {
            $value = (string)$value;
            $options[$value] = $value;
            if ($len < strlen($value)) {
                $len = strlen($value);
            }
        }
        $attributes += ['id' => $fieldName];
        $attributes += ['class' => 'numeric-' . $len];
        if (!strContains($attributes['class'], 'numeric')) {
            $attributes['class'] .= ' numeric-' . $len;
        }
        return $this->Form->select($fieldName, $options, $attributes);
    }

    /**
     * <select>タグの作成処理
     *
     * @param string $fieldName  フィールド名。
     * @param array  $options    セレクトボックスのオプション配列。
     * @param array  $attributes HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function select(string $fieldName, array $options, array $attributes = []): string
    {
        $attributes += ['id' => $fieldName];
        return $this->Form->select($fieldName, $options, $attributes);
    }

    /**
     * <input type='text'>タグの作成処理
     *
     * @param string $fieldName  フィールド名(兼ID)。
     * @param int    $maxLength  最大長。
     * @param array  $attributes HTML 属性等のオプション配列（classや初期値）。
     * @return string HTML文字列。
     */
    public function text(string $fieldName, int $maxLength, array $attributes = []): string
    {
        $attributes += ['id' => $fieldName, 'maxLength' => $maxLength];
        return $this->Form->text($fieldName, $attributes);
    }

    /**
     * <textarea>タグの作成処理
     *
     * @param string $fieldName  フィールド名(兼ID)。
     * @param int    $rows       rows属性の値。
     * @param array  $attributes HTML 属性等のオプション配列（classや初期値）。
     * @return string HTML文字列。
     */
    public function textarea(string $fieldName, int $rows, array $attributes = []): string
    {
        $attributes += ['id' => $fieldName, 'rows' => $rows];
        return $this->Form->textarea($fieldName, $attributes);
    }

    /**
     * <input type='radio'>タグの作成処理
     *
     * @param string $fieldName  フィールド名。
     * @param array  $options    ラジオボタンのオプション配列。
     * @param array  $attributes HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function radio(string $fieldName, array $options, array $attributes = []): string
    {
        $attributes += ['hiddenField' => FALSE];
        return $this->Form->radio($fieldName, $options, $attributes);
    }

    /**
     * <input type='checkbox'>タグの作成処理
     *
     * @param string $fieldName フィールド名。
     * @param array  $options   チェックボックスのオプション配列。
     * @return string HTML文字列。
     */
    public function checkbox(string $fieldName, array $options = []): string
    {
        $options += ['hiddenField' => FALSE];
        return $this->Form->checkbox($fieldName, $options);

    }

    /**
     * <input type='hidden'>タグの作成処理
     *
     * @param string $fieldName  フィールド名(兼ID)。
     * @param array  $attributes HTML 属性等のオプション配列（classや初期値）。
     * @return string HTML文字列。
     */
    public function hidden(string $fieldName, array $attributes = []): string
    {
        $attributes += ['id' => $fieldName];
        return $this->Form->hidden($fieldName, $attributes);
    }

    /**
     * <input type='file'>タグの作成処理
     *
     * @param string $fieldName  フィールド名(兼ID)。
     * @param array  $attributes HTML 属性等のオプション配列（classや初期値）。
     * @return string HTML文字列。
     */
    public function file(string $fieldName, array $attributes = []): string
    {
        $attributes += ['id' => $fieldName];
        return $this->Form->file($fieldName, $attributes);
    }

    /**
     * <img>タグの作成処理
     *
     * @param string $path  画像ファイルパス
     * @param string $id    id属性
     * @param string $class class属性
     * @param string $title title属性
     * @param string $alt   alt属性（※省略時はtitleと同じ）
     * @return string HTML文字列。
     */
    public function image(string $path, string $id, string $class, string $title, string $alt = ''): string
    {
        $options = compact('id', 'class', 'title', 'alt');
        if ($alt == '') {
            $options['alt'] = $title;
        }

        return $this->Html->image($path, $options);
    }

    /**
     * [M_FDB画像情報].[画像ファイル]の表示処理
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル].[添付ファイル]
     *
     * FdbImageControllerのshow()を呼ぶ。
     *
     * @param string $gyoshaCode       業者CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonItemCode   共通商品コード
     * @param string $imageKubun       画像区分
     * @param string $fileCode         添付ファイルCD（※[画像区分]='G99'の場合に指定が必要）
     * @param array  $options          <img>タグ指定用のオプション
     * @return string HTML文字列。
     */
    public function fdbImage(string $gyoshaCode, string $makerCode, string $makerPrivateCode, string $commonItemCode, string $imageKubun, string $fileCode = '', array $options = []): string
    {
        $url = $this->Url->build(['controller' => 'fdb-image', 'action' => 'show', 'prefix' => 'food/safety', '_base' => false])
            . "?gyoshaCode=$gyoshaCode&makerCode=$makerCode&makerPrivateCode=$makerPrivateCode&commonItemCode=$commonItemCode&imageKubun=$imageKubun&fileCode=$fileCode";
        return $this->Html->image($url, $options);
    }

    /**
     * [M_FDB画像情報_企業].[画像ファイル]の表示処理
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細_企業].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細_企業].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル_企業].[添付ファイル]
     *
     *  FdbImageControllerのshowKigyo()を呼ぶ。
     *
     * @param string $kigyoCode        企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonItemCode   共通商品コード
     * @param string $imageKubun       画像区分
     * @param string $fileCode         添付ファイルCD（※[画像区分]='G99'の場合に指定が必要）
     * @param array  $options          <img>タグ指定用のオプション
     * @return string HTML文字列。
     */
    public function fdbImageKigyo(string $kigyoCode, string $makerCode, string $makerPrivateCode, string $commonItemCode, string $imageKubun, string $fileCode = '', array $options = []): string
    {
        $url = $this->Url->build(['controller' => 'fdb-image', 'action' => 'show-kigyo', 'prefix' => 'food/safety', '_base' => false])
            . "?kigyoCode=$kigyoCode&makerCode=$makerCode&makerPrivateCode=$makerPrivateCode&commonItemCode=$commonItemCode&imageKubun=$imageKubun&fileCode=$fileCode";
        return $this->Html->image($url, $options);
    }

    /**
     * [M_FDB画像情報_承認前].[画像ファイル]の表示処理
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細_承認前].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細_承認前].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル_承認前].[添付ファイル]
     *
     *  FdbImageControllerのshowUnapproved()を呼ぶ。
     *
     * @param string $requestId        承認依頼ID
     * @param string $gyoshaCode       業者CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonItemCode   共通商品コード
     * @param string $imageKubun       画像区分
     * @param string $fileCode         添付ファイルCD（※[画像区分]='G99'の場合に指定が必要）
     * @param array  $options          <img>タグ指定用のオプション
     * @return string HTML文字列。
     */
    public function fdbImageUnapproved(string $requestId, string $gyoshaCode, string $makerCode, string $makerPrivateCode, string $commonItemCode, string $imageKubun, string $fileCode = '', array $options = []): string
    {
        $url = $this->Url->build(['controller' => 'fdb-image', 'action' => 'show-unapproved', 'prefix' => 'food/safety', '_base' => false])
            . "?requestId=$requestId&gyoshaCode=$gyoshaCode&makerCode=$makerCode&makerPrivateCode=$makerPrivateCode&commonItemCode=$commonItemCode&imageKubun=$imageKubun&fileCode=$fileCode";
        return $this->Html->image($url, $options);
    }

    /**
     * [WM_FDB画像情報].[画像ファイル]の表示処理
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[WM_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
     *
     *  FdbImageControllerのshowWork()を呼ぶ。
     *
     * @param string $createDate       作成日時
     * @param string $gyoshaCode       業者CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonItemCode   共通商品コード
     * @param string $imageKubun       画像区分
     * @param string $fileCode         添付ファイルCD（※[画像区分]='G99'の場合に指定が必要）
     * @param array  $options          <img>タグ指定用のオプション
     * @return string HTML文字列。
     */
    public function fdbImageWork(string $createDate, string $gyoshaCode, string $makerCode, string $makerPrivateCode, string $commonItemCode, string $imageKubun, string $fileCode = '', array $options = []): string
    {
        $url = $this->Url->build(['controller' => 'fdb-image', 'action' => 'show-work', 'prefix' => 'food/safety', '_base' => false])
            . "?createDate=$createDate&gyoshaCode=$gyoshaCode&makerCode=$makerCode&makerPrivateCode=$makerPrivateCode&commonItemCode=$commonItemCode&imageKubun=$imageKubun&fileCode=$fileCode";
        return $this->Html->image($url, $options);
    }

    /**
     * [TMP_FDB画像情報].[画像ファイル]の表示処理
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[TMP_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[TMP_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[TMP_FDBASPIT添付ファイル].[添付ファイル]
     *
     *  FdbImageControllerのshowTemp()を呼ぶ。
     *
     * @param string $createDate       作成日時
     * @param string $gyoshaCode       業者CD
     * @param string $kigyoCode        企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonItemCode   共通商品コード
     * @param string $imageKubun       画像区分
     * @param string $fileCode         添付ファイルCD（※[画像区分]='G99'の場合に指定が必要）
     * @param array  $options          <img>タグ指定用のオプション
     * @return string HTML文字列。
     */
    public function fdbImageTemp(string $createDate, string $gyoshaCode, string $kigyoCode, string $makerCode, string $makerPrivateCode, string $commonItemCode, string $imageKubun, string $fileCode = '', array $options = []): string
    {
        $url = $this->Url->build(['controller' => 'fdb-image', 'action' => 'show-unapproved', 'prefix' => 'food/safety', '_base' => false])
            . "?createDate=$createDate&gyoshaCode=$gyoshaCode&kigyoCode=$kigyoCode&makerCode=$makerCode&makerPrivateCode=$makerPrivateCode&commonItemCode=$commonItemCode&imageKubun=$imageKubun&fileCode=$fileCode";
        return $this->Html->image($url, $options);
    }
    //endregion

    //region <script>タグ関連
    /**
     * <script>タグの作成処理（PHP混在部での変数設定）
     *
     * @param array $jsParameters 画面JavaScriptの変数初期化用配列
     * @return string <script>タグとJavaScript変数定義の文字列。
     */
    public function makeScript(array $jsParameters): string
    {
        $script = PHP_EOL;
        $script .= /** @lang text */
            '<script type="text/javascript" language="JavaScript">' . PHP_EOL;
        $script .= '<!--' . PHP_EOL;
        //変数設定
        if (isset($jsParameters['url'])) {
            $list = $jsParameters['url'];
            foreach ($list as $item) {
                $urlOptions = $item;
                unset($urlOptions['const']);
                $script .= 'var ' . $item['const'] . ' = "' . $this->Url->build($urlOptions) . '";' . PHP_EOL;
            }
        }
        if (isset($jsParameters['string'])) {
            $list = $jsParameters['string'];
            foreach ($list as $item) {
                $script .= 'var ' . $item['const'] . ' = "' . $this->escapeJsStringValue($item['value']) . '";' . PHP_EOL;
            }
        }
        if (isset($jsParameters['number'])) {
            $list = $jsParameters['number'];
            foreach ($list as $item) {
                $script .= 'var ' . $item['const'] . ' = ' . $item['value'] . ';' . PHP_EOL;
            }
        }
        $script .= 'var UPLOAD_FILE_SIZE_MAX_MB = ' . UPLOAD_FILE_SIZE_MAX_MB . ';' . PHP_EOL;
        if (isset($jsParameters['boolean'])) {
            $list = $jsParameters['boolean'];
            foreach ($list as $item) {
                $script .= 'var ' . $item['const'] . ' = ' . ($item['value'] ? 'true' : 'false') . ';' . PHP_EOL;
            }
        }
        $script .= '-->' . PHP_EOL;
        $script .= /** @lang text */
            '</script>' . PHP_EOL;

        return $script;
    }

    /**
     * 文字列は「"」で囲むのでエスケープする。
     *
     * @param string $value 入力文字列
     * @return string エスケープ後文字列
     */
    private function escapeJsStringValue(string $value): string
    {
        $map = [
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 0, 0, // 49
            0, 0, 0, 0, 0, 0, 0, 0, 1, 1,
            1, 1, 1, 1, 1, 0, 0, 0, 0, 0,
            0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
            0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
            0, 1, 1, 1, 1, 1, 1, 0, 0, 0, // 99
            0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
            0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
            0, 0, 0, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1, // 149
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1, // 199
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1,
            1, 1, 1, 1, 1, 1, 1, 1, 1, 1, // 249
            1, 1, 1, 1, 1, 1, 1, // 255
        ];
        //「.」「/」を許容してみる
        $map[46] = 0;
        $map[47] = 0;

        // 文字エンコーディングはUTF-8
        $mbLength = mb_strlen($value, 'UTF-8');
        $utf32 = mb_convert_encoding($value, 'UTF-32', 'UTF-8');
        $convertMap = [0x0, 0xffffff, 0, 0xffffff];
        for ($i = 0, $encoded = ''; $i < $mbLength; $i++) {
            // Unicodeの仕様上、最初のバイトは無視してもOK
            $c = (ord($utf32[$i * 4 + 1]) << 16) + (ord($utf32[$i * 4 + 2]) << 8) + ord($utf32[$i * 4 + 3]);
            if ($c < 256 && $map[$c]) {
                if ($c < 10) {
                    $encoded .= '\\x0' . base_convert((string)$c, 10, 16);
                } else {
                    $encoded .= '\\x' . base_convert((string)$c, 10, 16);
                }
            } else if ($c == 2028) {
                $encoded .= '\\u2028';
            } else if ($c == 2029) {
                $encoded .= '\\u2029';
            } else {
                $encoded .= mb_decode_numericentity('&#' . $c . ';', $convertMap, 'UTF-8');
            }
        }
        return $encoded;
    }
    //endregion
}
