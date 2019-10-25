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
 * ASPITポータル共通部品としてのヘルパー
 * Foodからコピー
 *
 * @property FormHelper $Form
 * @property HtmlHelper $Html
 * @property UrlHelper  $Url
 * @category Helper
 */
class AspitPortalFoodHelper extends Helper
{
    /** 参照ヘルパー */
    public $helpers = ['Form', 'Html', 'Url'];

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
     * PDFアイコンの<img>タグの作成処理
     *
     * @param array $options HTML 属性等のオプション配列。
     * @return string HTML文字列。
     */
    public function pdfIcon(array $options = []): string
    {
        $options += ['class' => 'image-icon-resize'];
        if (!strContains($options['class'], 'image-icon-resize')) {
            $options['class'] .= ' image-icon-resize';
        }
        return $this->Html->image('icon/pdf.png', $options);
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
        $attributes += ['prependBlank' => FALSE, 'unlimitedYear' => FALSE, 'getsudo' => FALSE, 'disabled' => FALSE];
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
        if ($unlimitedYear) {
            $attributesYear['class'] = ($attributesYear['class'] ? $attributesYear['class'] . ' numeric-4' : 'numeric-4');
            $attributesYear['maxLength'] = '4';
            /** @noinspection PhpUndefinedMethodInspection マジックメソッド */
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
        $year .= '年 ';

        //月
        $attributesMonth = $attributes;
        $attributesMonth['id'] = $fieldPrefix . '_M';
        if (strlen($defaultValue) >= 7) {
            $attributesMonth += ['value' => substr($defaultValue, 5, 2)];
        }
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
            $month .= '月度 ';
        } else {
            $month .= '月 ';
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
        $attributes += ['prependBlank' => FALSE, 'unlimitedYear' => FALSE, 'withoutWeek' => FALSE, 'disabled' => FALSE];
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
        if ($unlimitedYear) {
            $attributesYear['class'] = ($attributesYear['class'] ? $attributesYear['class'] . ' numeric-4' : 'numeric-4');
            $attributesYear['maxLength'] = '4';
            /** @noinspection PhpUndefinedMethodInspection マジックメソッド */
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
        if ($disabled) {
            $class_on = 'image-button image-calender display-none';
            $class_off = 'image-calender';
        } else {
            $class_on = 'image-button image-calender';
            $class_off = 'image-calender display-none';
        }
        $calendar = $this->image('icon/parts_cal_red.png', 'img_' . $fieldPrefix . '_calender', $class_on, 'カレンダーを表示します');
        $calendar .= $this->image('icon/parts_cal_gl.png', 'img_' . $fieldPrefix . '_calender_off', $class_off, '');

        //年月日
        $nengappi = $this->Form->hidden($fieldPrefix, ['class' => 'aspit-nengappi']);

        return $year . '年 ' . $month . '月 ' . $day . '日 ' . $week . $calendar . $nengappi;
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
        /** @noinspection PhpUndefinedMethodInspection マジックメソッド */
        return $this->Form->text($fieldName, $attributes);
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
     * <script>タグの作成処理（PHP混在部での変数設定）
     *
     * @param array $jsParameters 画面JavaScriptの変数初期化用配列
     * @return string <script>タグとJavaScript変数定義の文字列。
     */
    public function makeScript($jsParameters): string
    {
        $script = '' . PHP_EOL;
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
                    $encoded .= '\\x0' . base_convert($c, 10, 16);
                } else {
                    $encoded .= '\\x' . base_convert($c, 10, 16);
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
}
