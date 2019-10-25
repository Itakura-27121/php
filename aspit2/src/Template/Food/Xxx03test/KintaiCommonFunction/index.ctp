<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[][]               $specialKigyoDataList
 * @var bool                    $existNormalKigyoData
 * @var mixed[][]               $normalKigyoDataList
 * @var string                  $currentDateTime
 * @var mixed[]                 $tjf390Form
 * ・BaseAspitFoodControllerで設定したView変数
 * @var array                   $jsParameters
 * ・AspitFoodViewで設定したView変数
 * @var string                  $program_css
 * @var string                  $message_js
 * @var string                  $program_js
 */

$session = $this->request->session();
$sessionData = $session->read();
?>
</br></br></br></br></br></br></br></br>
勤怠共通関数テスト用

<?php

$now = date_create('now');
$today = date_create('today');

$difDate = date_diff($today, $now);

$hour = $difDate->format('%h');

$minute = bcdiv($difDate->format('%i'), "60");

var_dump($difDate);
var_dump($hour);
var_dump($minute);
var_dump(bcadd($hour, (string)$minute));

//$todayMinus1 = date_create('today - 1 day');
//$dateInterval1 = date_diff($now, $today);
//$dateInterval2 = date_diff($now, $todayMinus1);
//var_dump($now);
//var_dump($today);
//var_dump($todayMinus1);
//var_dump($now - $today);
//var_dump($dateInterval1);
//var_dump($dateInterval2);
//
//$baseDate = date_create_immutable('2001/01/01');
//$tempDate = $baseDate->add($dateInterval1);
//$tempDate = $tempDate->add($dateInterval2);
//
//$dateInterval3 = date_diff($baseDate, $tempDate);
//var_dump($dateInterval3);
//
//echo $dateInterval3->format('%d日 %h時間 %i分 %s秒');
?>

<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
引数入力
<table style="border-collapse: collapse;color:white;background: #1c4fc4;">
<tr><td style="border: solid 1px;padding: 0.5em;">作成日時</td>                          <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="createDateTime"></td>
<td><span style="padding:5px;">形式:YYYY/MM/DD HH:NN:SS</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">AspitID</td>                           <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="aspitID"></td>
<td><span style="color:red;bold;padding:5px;">※未実装</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">SESSIONID</td>                           <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="sessionID"></td>
<td><span style="color:red;bold;padding:5px;">※仮配置</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">企業CD</td>                            <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="kigyoCode"></td>
<td><span style="padding:5px;">8桁</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">社員CD</td>                            <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="shainCode"></td>
<td><span style="padding:5px;">8桁</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">年月日</td>                            <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="nengappi"></td>
<td><span style="padding:5px;">形式:YYYY/MM/DD</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">打刻区分</td><td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="stampKubun"></td>
<td><span style="padding:5px;">打刻区分 1：出勤、2：退勤、3：入店、4：出店、5：休憩開始、6：休憩終了、7：休憩（分数指定）、8：カウント1、9：カウント2、10：カウント3</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">打刻時間 </td>                         <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="stampTime"></td>
<td><span style="padding:5px;">※打刻区分：1～10の場合、値あり　形式:YYYY/MM/DD HH:NN:SS</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">まるめ時間</td>                        <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="roundTime"></td>
<td><span style="padding:5px;">※打刻区分：1～10の場合、値あり　形式:HH:NN:SS</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">カウント</td>                          <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="count"></td>
<td><span style="padding:5px;">※打刻区分：1～10の場合、値あり</span></td></tr>
<tr><td style="border: solid 1px;padding: 0.5em;">店舗CD</td>                            <td style="border: solid 1px;padding: 0.5em;"><input type="text" value="" id="tenpoCode"></td>
<td><span style="padding:5px;">4桁</span></td></tr>
</table>

<table style="padding=10px;"><tr><td>
<input type="button" style="width:100px;height:50px;" value="勤怠" id="btnKintai" name="btnKintai">
</td>
<input type="button" style="width:100px;height:50px;" value="勤怠ﾊﾞｯﾁ" id="btnKintaiBatch" name="btnKintaiBatch">
</td>
<td>
<input type="button" style="width:100px;height:50px;" value="シフト" id="btnShift">
</td>
<td>
<input type="button" style="width:100px;height:50px;" value="タイムレコーダー" id="btnTimeRecorder">
</td></tr></table>

<table style="padding=10px;"><tr><td>
<input type="button" style="width:100px;height:50px;" value="テスト1" id="btnSetTest1" name="btnSetTest1">
</td>
</td></tr></table>

<?= $this->Form->end(); ?>
</br></br></br></br>
<div>
    <?= $this->Html->link('トップ画面へ戻る', ['controller' => '../../portal/top', 'action' => 'index']); ?>
</div>

<pre>
<?php var_dump($sessionData); ?>
</pre>

<?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
<?php /*◆ライブラリJS◆*/ ?>
