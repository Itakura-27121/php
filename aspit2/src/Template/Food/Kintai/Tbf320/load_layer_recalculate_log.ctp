<?php
//インポート
use App\Controller\Food\Kintai\Dao\Tbf320Dao;
use App\View\AspitFoodView;
use Cake\Routing\Router;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $recalculateLog
 */
?>

<div id="layerContainer_loadLayerRecalculateLog">
    <div class="flexbox-space-between">
        <div class="title-main">再計算実行履歴</div>
        <div>
            <div id="actionCloseLayer_loadLayerRecalculateLog" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerRecalculateLog" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerRecalculateLog" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerRecalculateLog', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerRecalculateLog">
        <label id="periodMessage">直近の10件のみ表示</label>
        <table id="detailTable_loadLayerRecalculateLog" class="detail-table">
            <thead>
            <tr>
                <td nowrap>再計算開始日時</td>
                <td nowrap>再計算終了日時</td>
                <td nowrap>実行ユーザ</td>
                <td nowrap>結果</td>
                <td nowrap>対象月度</td>
                <td nowrap>処理対象</td>
                <td nowrap>対象件数</td>
                <td nowrap>処理件数</td>
                <td nowrap>エラー件数</td>
                <?php if ($this->isPc()): ?>
                    <td nowrap>詳細</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
                <?php foreach ($recalculateLog as $key => $row): ?>
                    <tr>
                        <td><span><?= h($row['開始日時']) ?></span></td>
                        <td><span><?= h($row['終了日時']) ?></span></td>
                        <td><span><?= h($row['実行ﾕｰｻﾞID']) ?></span></td>
                        <td class="<?= h($row['表示用処理ｽﾃｰﾀｽクラス名']) ?>">
                            <span><?= h($row['処理ｽﾃｰﾀｽ']) ?></span>
                            <?php if ($row['処理ｽﾃｰﾀｽCD'] < Tbf320Dao::SHORI_STATUS_SUCCESS): ?>
                                <?= $this->AspitFood->hidden('reDisplayFlag', ['val' => '1']); ?>
                            <?php endif; ?>
                        </td>
                        <td><span><?= h(substr($row['対象月度'], 0, 4) . '年' . substr($row['対象月度'], -2) . '月度') ?></span></td>
                        <td><span><?= h($row['再計算実行対象']) ?></span></td>
                        <td><span><?= h($row['対象件数']) ?></span></td>
                        <td><span><?= h($row['処理件数']) ?></span></td>
                        <td><span><?= h($row['ｴﾗｰ件数']) ?></span></td>
                        <?php if ($this->isPc()): ?>
                            <td>
                                <?php if ($row['処理ｽﾃｰﾀｽ'] >= Tbf320Dao::SHORI_STATUS_SUCCESS): ?>
                                    <div class="csv-download-button text-button">
                                        <?= $this->AspitFood->csvIcon() ?>
                                        <?= $this->AspitFood->hidden('', ['val' => h($row['ID']), 'class' => 'shoriId']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => Router::url(['action' => 'downloadFile', '_base' => false])]); ?>
        <?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
<input type="hidden" id="resultCode_loadLayerRecalculateLog" value="<?= h($resultCode) ?>"/>
