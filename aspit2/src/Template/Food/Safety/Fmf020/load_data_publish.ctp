<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の公開設定画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $settingList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<?php /* 公開対象一覧 */ ?>
<div id="publishTargetListContainer">
    <table class="detail-table">
        <thead>
        <tr>
            <td colspan="2"></td>
        </tr>
        </thead>
        <tbody>
        <?php
        // TODO:まだ適当
        ?>
        <tr>
            <td>
                <?= $this->AspitFood->checkbox('check1', ['id' => 'check', 'checked' => '1']) ?>
            </td>
            <td><?= h(date_create_immutable()->format('Y/m/d H:i')) ?></td>
        </tr>
        <tr>
            <td>
                <?= $this->AspitFood->checkbox('check2', ['id' => 'check', 'checked' => '1']) ?>
            </td>
            <td><?= h(date_create_immutable()->format('Y/m/d H:i')) ?></td>
        </tr>
        </tbody>
    </table>
</div>

<input type="hidden" id="viewTemplate" value="<?= h($requestData['viewTemplate']) ?>"/>
<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
