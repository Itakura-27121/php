<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の入力画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $settingList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                名称検索可否
                <input type="hidden" class="id" value="description_enableSearchName">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->radio('enableSearchName', EnableFilter::getList10(), ['val' => $settingList['名称検索可否']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                数量最小値
                <input type="hidden" class="id" value="description_minAmount">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('minAmount', 8, ['class' => 'numeric-8', 'val' => $settingList['数量最小値']]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                数量最大値
                <input type="hidden" class="id" value="description_maxAmount">
                <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
            </span>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <?= $this->AspitFood->text('maxAmount', 8, ['class' => 'numeric-8', 'val' => $settingList['数量最大値']]); ?>
            </div>
        </td>
    </tr>
</table>
<?php /*▼▼▼ 引継ぎパラメータ ▼▼▼*/ ?>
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

<input type="hidden" id="viewTemplate" value="<?= h($requestData['viewTemplate']) ?>"/>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
