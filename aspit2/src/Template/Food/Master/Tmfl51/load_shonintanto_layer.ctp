<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $shonintantoData
 * @var array         $meisaiFormData
 * @var string        $resultMessage
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */

?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_loadShonintantoLayer">
    <div>
        <div class="flexbox-flex-end">
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
        <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
        <div id="view03MessageContainer">
            <div class="flexbox-center">
                <span id="view03MessageText" class="notice-message"><?= $resultMessage ?></span>
            </div>
        </div>
    </div>
    <?php if (count($shonintantoData) !== 0): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
        <div id="load_shonintanto_layerMeisai">
            <div id="comment">
                「<?= h($meisaiFormData['userId']) ?>」は以下の食材承認担当にも関連付けされています。
            </div>
            <table id="detailTable_load_shonintanto_layerMeisai" class="detail-table">
                <thead>
                <tr>
                    <td class="">食材承認担当コード</td>
                    <td class="">食材承認担当名</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($shonintantoData as $key => $row): ?>
                    <tr>
                        <td id="shonintanto_code">
                            <span><?= h($row['食材承認担当CD']) ?></span>
                        </td>
                        <td>
                            <span><?= h($row['食材承認担当名']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadShonintantoLayer" value="<?= h($resultCode) ?>"/>
