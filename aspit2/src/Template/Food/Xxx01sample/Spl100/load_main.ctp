<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「リリースファイル対象案件管理」のメイン部再表示のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $mainDataList
 * @version Rev 19.12.24 No.52 社内環境対応 新規作成 by 吉村
 */
?>
<?php if ($mainDataList): ?>
    <table id="detailTable" class="detail-table">
        <thead>
        <tr>
            <td rowspan="2">登録<br>状態</td>
            <td colspan="6">Backlog情報</td>
            <td colspan="2">[管理_リリース案件マスタ]情報</td>
            <td rowspan="2">操作</td>
        </tr>
        <tr>
            <?php /* Backlog情報 */ ?>
            <td>種別</td>
            <td>課題キー</td>
            <td>件名</td>
            <td>ステータス<br>（状態）</td>
            <td>期限日</td>
            <td>担当者</td>
            <?php /* [管理_リリース案件マスタ]情報 */ ?>
            <td>案件No</td>
            <td>案件名（※補足情報）</td>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($mainDataList as $key => $row): ?>
            <tr>
                <td>
                    <span id="record_<?= $key ?>"><?= ($row['案件No'] ? '登録済' : '未登録') ?></span>
                </td>
                <td><?= h($row['IssueTypeName']) ?></td>
                <td><?= h($row['IssueKey']) ?></td>
                <td><?= h($row['Summary']) ?></td>
                <td><?= lfToBr(h($row['Customステータス'] ? $row['Customステータス'] . "\n（" . $row['StatusName'] . "）" : $row['StatusName'])) ?></td>
                <td><?= h($row['DueDate']) ?></td>
                <td><?= h($row['AssigneeName']) ?></td>
                <td>
                    <?= $this->AspitFood->hidden('backupNo_' . $key, ['val' => $row['案件No']]); ?>
                    <?= $this->AspitFood->hidden('keyId_' . $key, ['val' => $row['KeyId']]); ?>
                    <span id="no_<?= $key ?>" class="link-text" data-no="<?= h($row['案件No']) ?>">
                        <?= h($row['案件No']) ?>
                    </span>
                    <?= $this->AspitFood->text('newNo_' . $key, 10, ['class' => 'numeric-6 display-none', 'val' => $row['案件No'] ? $row['案件No'] : $row['KeyId']]); ?>
                </td>
                <td>
                    <span id="name_<?= $key ?>" class="link-text" data-no="<?= h($row['案件No']) ?>">
                        <?= h($row['案件名']) ?>
                    </span>
                    <?= $this->AspitFood->text('newName_' . $key, 50, ['class' => 'width-full display-none', 'val' => $row['案件名'] ? $row['案件名'] : $row['Summary']]); ?>
                </td>
                <td>
                    <div class="flexbox-center">
                        <div id="modifyButton_<?= $key ?>" data-key="<?= $key ?>" class="text-button request-action-button modify-button">
                            編集
                        </div>
                        <div id="insertButton_<?= $key ?>" data-key="<?= $key ?>" class="text-button request-action-button insert-button display-none">
                            登録
                        </div>
                        <div id="updateButton_<?= $key ?>" data-key="<?= $key ?>" class="text-button request-action-button update-button display-none">
                            更新
                        </div>
                        <div id="deleteButton_<?= $key ?>" data-key="<?= $key ?>" class="text-button request-action-button delete-button <?= ($row['案件No'] ? '' : 'display-none') ?>">
                            削除
                        </div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMain" value="<?= h($resultCode) ?>"/>
