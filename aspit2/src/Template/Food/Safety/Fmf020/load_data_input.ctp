<?php
//インポート
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の入力画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $fdbZeroColumn
 * @var array         $fdbColumnList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */

//承認ルートセレクトの<option> TODO: とりあえずベタ書き M_FDB承認ルートから取得？
$shoninList = [];
for ($i = 1000; $i < 1010; $i++) {
    $shoninList[] = [
        'code' => $i,
        'name' => "承認ルート_$i"
    ];
}
$shoninOptions = [];
$shoninOptions[0] = '選択してください';
$shoninOptions[99999] = '承認機能を使用しない';
foreach ($shoninList as $item) {
    $shoninOptions[$item['code']] = $item['name'];
}

?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<div class="flexbox-center">
    <span class="notice-message">
       各タブの入力が完了したら「次へ」ボタンを押してください。
    </span>
</div>
<?php /* ▼▼▼ 固定項目 ▼▼▼ */ ?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label table-cell-center" colspan="2">
            <?= h(MasterKeyCode::getList()[$requestData['masterKeyCd']]); ?>
        </td>
    </tr>
    <?php foreach ($fdbZeroColumn['columnList'] as $code => $item): ?>
        <tr>
            <td class="criteria-cell-label">
                <?= h($item['項目名']); ?>
                <?php if ($item['必須区分'] === '1'): ?>
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                <?php endif; ?>
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?php
                    //TODO : メモ）MasterKeyCode によって特殊なレイアウトが存在する
                    //TODO : ・ITF ： ITFコード -> ボタン追加
                    //TODO : ・内訳 ： 内訳商品のメーカープライベートコード -> ボタン追加　新規追加／削除
                    //TODO :         追加すると下にリンクが出る。リンクを押すと新規追加時の情報を表示する
                    //TODO : ・画像 ： カテゴリCDが同じなのに上部とタブ内で分ける必要がある。。。
                    //TODO : ・
                    ?>
                    <?php //TODO : idが仮 ?>
                    <?php if ($item['要素'] === '1'): // セレクトボックス ?>
                        <?= $this->AspitFood->select("input_$code", $item['codeList']); ?>
                    <?php elseif ($item['要素'] === '2'): // テキストエリア ?>
                        <?= $this->AspitFood->textarea("input_$code", 2); ?>
                    <?php else: // テキスト ?>
                        <?= $this->AspitFood->text("input_$code", $item['ﾁｪｯｸ用桁数'], ['class' => "numeric-{$item['ﾁｪｯｸ用桁数']}"]); ?>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php //TODO: 承認機能を利用する場合のみ表示する。 ?>
    <tr>
        <td class="criteria-cell-label table-cell-center" colspan="2">
            承認情報
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            承認ルート
            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->select('shonin-route', $shoninOptions); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label table-cell-center" colspan="2">
            表示項目の絞り込み
        </td>
    </tr>
    <tr>
        <td colspan="2">
            <div id="toggleFilterColumnArea" class="flexbox-flex-start">
                <div id="filter_toggleOn" class="toggle-checkbox-button text-button normal-color-button">全選択</div>
                <div id="filter_toggleOff" class="toggle-checkbox-button text-button normal-color-button">全選択解除</div>
                <div id="actionLoadData_reload" class="toggle-checkbox-button text-button base-color-button">選択した内容で表示項目を絞り込む</div>
            </div>
            <div id="filterColumnArea">
                <?php foreach (Fmf020Define::getFilterColumn($requestData) as $item): ?>
                    <div>
                        <label>
                            <?= $this->AspitFood->checkbox($item['name'], ['checked' => $item['checked']]); ?>
                            <?= h($item['label']); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </td>
    </tr>
</table>
<?php /* ▲▲▲ 固定項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ タブ項目 ▼▼▼ */ ?>
<?php //TODO: id="xxx_loadData" 妥当か？ ?>
<?php //TODO: 枠だけ作成 ?>
<div id="tabArea_loadData" class="criteria-tab-area flexbox-flex-start">
    <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-on" data-tab-type="shohin">
        商品情報
    </div>
    <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off" data-tab-type="itf">
        ITF情報
    </div>
    <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off" data-tab-type="uchiwake">
        内訳情報
    </div>
    <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off" data-tab-type="image">
        画像・添付ファイル情報
    </div>
    <div class="criteria-tab-after"></div>
</div>
<?php
// TODO: 既存メモ
// TODO: １．更新時に非活性になる項目があるが、M_FDBﾏｽﾀ項目名管理.項目連番 を直接指定して非活性かどうか判定してる。。テーブルに非活性フラグを追加したいが。
// TODO: ２．


?>
<div id="detailTabArea_loadData">
    <?php /* ★商品情報の領域・ココカラ */ ?>
    <?php if ($requestData['masterKeyCd'] === MasterKeyCode::SHOHIN): ?>
        <div id="criteriaTabContent_shohin" class="criteria-tab-content">
            <div class="criteria-none-tab-area">
                <div id="actionResetCriteria_shohin" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="shohinTable_loadData" class="criteria-table">
                <?php foreach ($fdbColumnList as $fdbColumn): ?>
                    <?php
                    // グループヘッダタイトル
                    $groupContents = $fdbColumn['name'] ?: '';
                    ?>
                    <?php foreach ($fdbColumn['columnList'] as $code => $item): ?>
                        <?php if ($groupContents > ''): ?>
                            <tr>
                                <td class="criteria-cell-label table-cell-center" colspan="2"><?= h($groupContents) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="criteria-cell-label">
                                <?= h($item['項目名']); ?>
                                <?php if ($item['必須区分'] === '1'): ?>
                                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flexbox-flex-start">
                                    <?php //TODO : idが仮 ?>
                                    <?php if ($item['要素'] === '1'): // セレクトボックス ?>
                                        <?= $this->AspitFood->select("input_$code", $item['codeList']); ?>
                                    <?php elseif ($item['要素'] === '2'): // テキストエリア ?>
                                        <?= $this->AspitFood->textarea("input_$code", 2); ?>
                                    <?php else: // テキスト ?>
                                        <?= $this->AspitFood->text("input_$code", $item['ﾁｪｯｸ用桁数'], ['class' => "numeric-{$item['ﾁｪｯｸ用桁数']}"]) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php
                        $groupContents = '';
                        ?>
                    <?php endforeach; ?>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
    <?php /* ★商品情報の領域・ココマデ */ ?>

    <?php /* ★ITF情報の領域・ココカラ */ ?>
    <?php if ($requestData['masterKeyCd'] === MasterKeyCode::ITF): ?>
        <div id="criteriaTabContent_itf" class="criteria-tab-content display-none">
            <div class="criteria-none-tab-area">
                <div id="actionResetCriteria_itf" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="itfTable_loadData" class="criteria-table">
                <?php foreach ($fdbColumnList as $fdbColumn): ?>
                    <?php
                    // グループヘッダタイトル
                    $groupContents = $fdbColumn['name'] ?: '';
                    ?>
                    <?php foreach ($fdbColumn['columnList'] as $code => $item): ?>
                        <?php if ($groupContents > ''): ?>
                            <tr>
                                <td class="criteria-cell-label table-cell-center" colspan="2"><?= h($groupContents) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="criteria-cell-label">
                                <?= h($item['項目名']); ?>
                                <?php if ($item['必須区分'] === '1'): ?>
                                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flexbox-flex-start">
                                    <?php //TODO : idが仮 ?>
                                    <?php if ($item['要素'] === '1'): // セレクトボックス ?>
                                        <?= $this->AspitFood->select("input_$code", $item['codeList']); ?>
                                    <?php elseif ($item['要素'] === '2'): // テキストエリア ?>
                                        <?= $this->AspitFood->textarea("input_$code", 2); ?>
                                    <?php else: // テキスト ?>
                                        <?= $this->AspitFood->text("input_$code", $item['ﾁｪｯｸ用桁数'], ['class' => "numeric-{$item['ﾁｪｯｸ用桁数']}"]) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php
                        $groupContents = '';
                        ?>
                    <?php endforeach; ?>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <?php if ($requestData['masterKeyCd'] === MasterKeyCode::UCHIWAKE): ?>
        <div id="criteriaTabContent_uchiwake" class="criteria-tab-content display-none">
            <div class="criteria-none-tab-area">
                <div id="actionResetCriteria_uchiwake" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="uchiwakeTable_loadData" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="2">内訳情報</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label"></td>
                    <td></td>
                </tr>
            </table>
        </div>
    <?php endif; ?>
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <?php if ($requestData['masterKeyCd'] === MasterKeyCode::IMAGE): ?>
        <div id="criteriaTabContent_image" class="criteria-tab-content display-none">
            <div class="criteria-none-tab-area">
                <div id="actionResetCriteria_image" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="imageTable_loadData" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="2">画像・添付ファイル情報</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label"></td>
                    <td></td>
                </tr>
            </table>
        </div>
    <?php endif; ?>
    <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>
</div>
<?php /* ▲▲▲ タブ項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
<?php
/**
 * inputFormに含まれる名称かどうか判定
 *
 * TODO: ↑にあるinput要素を $nameList に追加？
 * TODO: $includeFormName がそもそもいらないかも
 *
 * @param string $name 名称
 * @return bool inputFormに含まれる名称の場合true
 */
$includeFormName = function (string $name) {
    $nameList = ['page', 'limit', 'aspitDummy', 'key'];
    if (in_array($name, $nameList)) {
        return true;
    }
    return false;
};
?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!$includeFormName($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /*▲▲▲ 引継ぎパラメータ ▲▲▲*/ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="viewType" value="<?= h($requestData['viewType']) ?>"/>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
