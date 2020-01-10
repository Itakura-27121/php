<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「リリースファイル対象案件管理」のリリースファイル対象案件管理画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var string        $matterNo
 * @var array         $fileInfoListList
 * @version Rev 19.12.24 No.52 社内環境対応 新規作成 by 吉村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                案件No
            </td>
            <td>
                <div class="flexbox-space-between">
                    <div>
                        <?= $this->AspitFood->formCreate(NULL, ['id' => 'reloadForm', 'type' => 'get']); ?>
                        <?= $this->AspitFood->text('no', 10, ['class' => 'alphabet numeric-6', 'val' => $matterNo]); ?>
                        <?= $this->AspitFood->formEnd(); ?>
                    </div>
                    <div id="actionSearch" class="request-action-button text-button">
                        表示更新
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

<!--メッセージ部-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<?= $this->AspitFood->hidden('matterNo', ['val' => $matterNo]); ?>
<div class="criteria-none-tab">
    <p>リリース対象ＳＶＦ</p>
    <table id="svfTable" class="detail-table">
        <thead>
        <tr>
            <td>XMLファイル名</td>
            <td>補足説明</td>
            <td>操作</td>
        </tr>
        </thead>
        <tbody>
        <?php if ($fileInfoListList['svf']): ?>
            <?php foreach ($fileInfoListList['svf'] as $key => $fileInfoList): ?>
                <tr id="updateSvfRow_<?= h($key) ?>">
                    <td><?= h($fileInfoList['SVF定義ファイル名']) ?></td>
                    <td>
                        <?= $this->AspitFood->hidden('fileName_' . $key, ['val' => $fileInfoList['SVF定義ファイル名']]); ?>
                        <?= $this->AspitFood->textarea('remarks_' . $key, 2, ['class' => 'width-full', 'val' => $fileInfoList['補足説明']]); ?>
                    </td>
                    <td>
                        <div class="flexbox-center">
                            <div id="updateSvfButton_<?= h($key) ?>"
                                 class="text-button request-action-button update-svf-button"
                                 data-key="<?= h($key) ?>">
                                更新
                            </div>
                            <div id="deleteSvfButton_<?= h($key) ?>"
                                 class="text-button request-action-button delete-svf-button"
                                 data-key="<?= h($key) ?>">
                                削除
                            </div>
                            <span id="actionSvfText_<?= h($key) ?>" class="display-none">処理中</span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        <tr id="insertSvfRow">
            <td>
                <?= $this->AspitFood->text('fileName', 30, ['class' => 'width-full']); ?>
            </td>
            <td>
                <?= $this->AspitFood->textarea('remarks', 3, ['class' => 'width-full']); ?>
            </td>
            <td>
                <div class="flexbox-center">
                    <div id="insertSvfButton"
                         class="text-button request-action-button insert-svf-button">
                        登録
                    </div>
                    <span id="actionSvfText" class="display-none">処理中</span>
                </div>
            </td>
        </tr>
        </tbody>
    </table>
</div>

<div class="criteria-none-tab">
    <p>リリース対象テーブル</p>
    <table id="tableTable" class="detail-table">
        <thead>
        <tr>
            <td>テーブル名</td>
            <td>変更内容</td>
            <td>操作</td>
        </tr>
        </thead>
        <tbody>
        <?php if ($fileInfoListList['table']): ?>
            <?php foreach ($fileInfoListList['table'] as $key => $fileInfoList): ?>
                <tr id="updateTableRow_<?= h($key) ?>">
                    <td><?= h($fileInfoList['テーブル名']) ?></td>
                    <td>
                        <?= $this->AspitFood->hidden('tableName_' . $key, ['val' => $fileInfoList['テーブル名']]); ?>
                        <?= $this->AspitFood->textarea('content_' . $key, 3, ['class' => 'width-full', 'val' => $fileInfoList['変更内容']]); ?>
                    </td>
                    <td>
                        <div class="flexbox-center">
                            <div id="updateTableButton_<?= h($key) ?>"
                                 class="text-button request-action-button update-table-button"
                                 data-key="<?= h($key) ?>">
                                更新
                            </div>
                            <div id="deleteTableButton_<?= h($key) ?>"
                                 class="text-button request-action-button delete-table-button"
                                 data-key="<?= h($key) ?>">
                                削除
                            </div>
                            <span id="actionTableText_<?= h($key) ?>" class="display-none">処理中</span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        <tr id="insertTableRow">
            <td>
                <?= $this->AspitFood->text('tableName', 64, ['class' => 'width-full']); ?>
            </td>
            <td>
                <?= $this->AspitFood->textarea('content', 3, ['class' => 'width-full']); ?>
            </td>
            <td>
                <div class="flexbox-center">
                    <div id="insertTableButton"
                         class="text-button request-action-button insert-table-button">
                        登録
                    </div>
                </div>
            </td>
        </tr>

        </tbody>
    </table>
</div>

<div class="criteria-none-tab">
    <p>参考：[管理_リリース案件ファイルマスタ]</p>
    <table id="readOnlyTable" class="border-table">
        <thead>
        <tr>
            <td class="criteria-cell-label">リポジトリ</td>
            <td class="criteria-cell-label">ファイルパス</td>
        </tr>
        </thead>
        <tbody>
        <?php
        $repositoryList = ['asp', 'php', 'vb_net_batch', 'vb_net_local', 'script_sql', 'vb6', 'java',];
        ?>
        <?php foreach ($repositoryList as $repository): ?>
            <?php if ($fileInfoListList[$repository]): ?>
                <?php foreach ($fileInfoListList[$repository] as $key => $fileInfoList): ?>
                    <tr>
                        <?php if ($key === 0): ?>
                            <td class="cell-plain"
                                rowspan="<?= count($fileInfoListList[$repository]) ?>"><?= h($repository) ?></td>
                        <?php endif; ?>
                        <td class="cell-plain"><?= h($fileInfoList['ファイルパス']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
