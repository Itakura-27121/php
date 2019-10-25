<?php
//インポート
use App\View\AppView;

/**
 * ・Viewクラス
 * @var AppView   $this
 * ・Controllerで設定したView変数
 * @var           $selectExistData_1
 * @var           $selectExistData_2
 * @var           $selectCaluculateFirst
 * @var           $selectFirst_bitValue
 * @var           $selectFirst_tinyintValue
 * @var           $selectFirst_smallintValue
 * @var           $selectFirst_intValue
 * @var           $selectFirst_numericValue
 * @var           $selectFirst_moneyValue
 * @var           $selectFirst_varcharValue
 * @var           $selectFirstRow
 * @var           $selectFirstCol
 * @var           $selectKeyValueData
 * @var           $selectArrayData
 * @var           $selectPageData_1
 * @var           $selectPageData_2
 */
?>
<!--suppress HtmlUnknownTag -->
<h1>SQL発行APIの実験用</h1>

<hr>

<h2>selectExistData_1</h2>
<code>
    <pre><?php var_dump($selectExistData_1); ?></pre>
</code>

<hr>

<h2>selectExistData_2</h2>
<code>
    <pre><?php var_dump($selectExistData_2); ?></pre>
</code>

<hr>

<h2>selectCaluculateFirst</h2>
<code>
    <pre><?php var_dump($selectCaluculateFirst); ?></pre>
</code>

<hr>

<h2>selectFirst_bitValue</h2>
<code>
    <pre><?php var_dump($selectFirst_bitValue); ?></pre>
</code>

<code>
    <pre>boolにキャストすると・・・<?php var_dump((bool)$selectFirst_bitValue); ?></pre>
</code>

<hr>

<h2>selectFirst_tinyintValue</h2>
<code>
    <pre><?php var_dump($selectFirst_tinyintValue); ?></pre>
</code>

<hr>

<h2>selectFirst_smallintValue</h2>
<code>
    <pre><?php var_dump($selectFirst_smallintValue); ?></pre>
</code>

<hr>

<h2>selectFirst_intValue</h2>
<code>
    <pre><?php var_dump($selectFirst_intValue); ?></pre>
</code>

<hr>

<h2>selectFirst_numericValue</h2>
<code>
    <pre><?php var_dump($selectFirst_numericValue); ?></pre>
</code>

<hr>

<h2>selectFirst_moneyValue</h2>
<code>
    <pre><?php var_dump($selectFirst_moneyValue); ?></pre>
</code>

<hr>

<h2>selectFirst_varcharValue</h2>
<code>
    <pre><?php var_dump($selectFirst_varcharValue); ?></pre>
</code>

<hr>

<h2>selectFirstRow</h2>
<code>
    <pre><?php var_dump($selectFirstRow); ?></pre>
</code>

<hr>

<h2>selectFirstCol</h2>
<code>
    <pre><?php var_dump($selectFirstCol); ?></pre>
</code>

<hr>

<h2>selectKeyValueData</h2>
<code>
    <pre><?php var_dump($selectKeyValueData); ?></pre>
</code>

<hr>

<h2>selectArrayData</h2>
<code>
    <pre><?php var_dump($selectArrayData); ?></pre>
</code>

<hr>

<h2>selectPageData_1</h2>
１ページ15行で1ページ目
<code>
    <pre><?php var_dump($selectPageData_1); ?></pre>
</code>

<hr>

<h2>selectPageData_2</h2>
１ページ5行で2ページ目
<code>
    <pre><?php var_dump($selectPageData_2); ?></pre>
</code>

<hr>

<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>
