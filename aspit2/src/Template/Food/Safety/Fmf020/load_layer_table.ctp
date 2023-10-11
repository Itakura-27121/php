<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の表入力レイヤ（合計無し）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var string        $title
 * @var array         $numberKeyList
 * @var array         $nameList
 * @var array         $valueList
 * @var bool          $isSum
 * @var int           $sum
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */

//サブタイトル用
$names = array_map(function ($name) {
    return "「{$name}」";
}, $nameList);
?>

<div id="layerContainer_loadTableLayer">
    <div class="flexbox-space-between">
        <div class="title-main"><?= h($title . '　' . '表入力') ?></div>
        <div>
            <div id="actionCloseLayer_loadTableLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="title-sub">
        <?= h(join('', $names) . 'の入力を行います。'); ?><br>
        入力後のデータは区切り文字として$を使用します。<br>
        使用資材(部位名)に$を使用しないでください。
    </div>
    <div id="detailArea_loadTableLayer">
        <table id="detailTable_loadTableLayer" class="detail-table">
            <thead>
            <tr>
                <td class="">番号</td>
                <?php foreach ($nameList as $column => $name): ?>
                    <td class=""><?= h($name) ?></td>
                <?php endforeach; ?>
                <td class="">削除</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($valueList as $index => $values): ?>
                <?php
                $key = $index + 1;
                ?>
                <tr>
                    <td class="table-cell-center"><?= h($key) ?></td>
                    <?php foreach ($nameList as $column => $name): ?>
                        <?php
                        $data = $values[$column];
                        $id = "tableInput_{$data['number']}_$key";
                        ?>
                        <td class="table-layer-tbody-<?= h($numberKeyList[$column]) ?>">
                            <?php if (count($data['codeList']) > 0): //セレクトボックス表示 ?>
                                <?= $this->AspitFood->select($id, $data['codeList'], ['value' => $data['value']]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->text($id, 50, ['value' => $data['value']]); ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="">
                        <div class="normal-button text-button base-color-button">行削除</div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <input type="hidden" id="tableLayerTheadName1" value="<?= h($numberKeyList['name1']) ?>"/>
        <input type="hidden" id="tableLayerTheadName2" value="<?= h($numberKeyList['name2']) ?>"/>
        <input type="hidden" id="tableLayerTheadName3" value="<?= h($numberKeyList['name3']) ?>"/>
    </div>
    <div id="additionalArea_loadTableLayer" class="flexbox-space-between">
        <div>
            <div id="actionAddRow_loadTableLayer" class="normal-button text-button base-color-button">行追加</div>
        </div>
        <div>
            <?php if ($isSum): ?>
                <table id="sumTable_loadTableLayer" class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label">合計</td>
                        <td class=""><span id="sumText_loadTableLayer"><?= h($sum) ?></span>%</td>
                    </tr>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionInput_loadTableLayer" class="normal-button text-button base-color-button">入力値反映</div>
        </div>
    </div>
</div>
<input type="hidden" id="resultCode_loadTableLayer" value="<?= h($resultCode) ?>"/>
