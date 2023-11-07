<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報登録依頼」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $shiiresakiSelect
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?php if ($pagingData->total > 0 || $this->getAspitSession()->workUserType() !== UserType::SHIIRE): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_mail', 'type' => 'post']); ?>

    <div id="divLoadMeisai_mail">
        <div id="deleteMailList_Area" class="flexbox-space-between">
            <label class="cell_field">メール送信待ちリスト</label>
            <div id="deleteMailList_all" class="text-button input-button normal-color-button">全て削除</div>
        </div>
        <table id="mailTable" class="detail-table">
            <thead>
            <tr>
                <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                    <td class="shiiresakiName_mail">
                        仕入先名称
                    </td>
                <?php endif; ?>
                <td class="shiiresakiCode_mail">仕入先食材コード</td>
                <td class="shiiresakiShokuzaiName_mail">仕入先食材名称</td>
                <td class="operation_mail">操作</td>
            </tr>
            </thead>
            <tbody>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <?= $this->AspitFood->select('shiiresaki_mail', $shiiresakiSelect,
                            ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                    <td class="shiiresakiCode_mail">
                        <?= $this->AspitFood->text('shiiresakiShokuzaiCodeForm', 13, ['class' => 'width-full']); ?>
                    </td>
                    <td class="shiiresakiShokuzaiName_mail">
                        <?= $this->AspitFood->text('shiiresakiShokuzaiNameForm', 50, ['class' => 'width-full']); ?>
                    </td>
                    <td class="operation_mail">
                        <div id="addNewShokuzai" class="text-button input-button normal-color-button">新規食材追加</div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU): ?>
                        <td class="shiiresakiName_mail">
                            <span><?= h($row['業者名称']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="shiiresakiShokuzaiCode_mail">
                        <label class="shokuzaiCodeLabel"><?= h($row['業者食材CD']) ?></label>
                        <input type="hidden" id="hidShokuzaiCode_<?=h($key)?>" value="<?= h($row['業者食材CD']) ?>">
                    </td>
                    <td class="shiiresakiShokuzaiName_mail">
                        <label class="shokuzaiNameLabel"><?= h($row['業者食材名称']) ?></label>
                    </td>
                    <td class="operation_mail">
                        <div class="text-button input-button normal-color-button deleteMailList">削除</div>
                    </td>
                    <input type="hidden" class="targetCode"
                           value="<?= h($this->getAspitSession()->workUserType() === UserType::HONBU ? $row['業者CD']: $row['ﾒｰｶｰCD']) ?>"/>
                    <input type="hidden" class="shokuzaiExistFlg" value="<?= h($row['新規ﾌﾗｸﾞ']) ?>"/>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php else:?>
<div id="mailListTitleArea">
    <label class="cell_field">メール送信待ちリスト</label>
</div>
<div id="mailListMessageArea" class="text-center">
    <span id="messageText_mailList" class="notice-message">
        メール送信待ちデータがありません。<br>
        食材一覧から食材を追加してください。
    </span>
</div>
<?php endif; ?>

<input type="hidden" id="resultCode_mail" value="<?= h($resultCode) ?>"/>

