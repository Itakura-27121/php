<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[][]     $historyOfPreviewDataList
 * @var mixed[][]     $searchCriteriaDataList
 * @var mixed[][]     $searchFormData
 * @var boolean       $processFlag
 * @var int           $resultCode
 */
?>
<div id="view02LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 toggle-criteria-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div id="view02SubText">直近３日分を表示</div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view02MessageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="view02MessageText" class="notice-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <div id="view02Meisai">
        <label id="meisaiMassage" class="display-none">
            ※出力データが多い場合、処理に時間がかかる場合がございます。<br>
            　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。
        </label>
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>プレビュー</td>
                <td>実行日時</td>
                <td>実行ユーザID</td>
                <td>処理ｽﾃｰﾀｽ</td>
                <td>詳細情報</td>
            </tr>
            </thead>
            <tbody>
            <input type="hidden" id="idShoriStatus" value="<?= h($processFlag ? 'process' : 'complete') ?>">
            <?php foreach ($historyOfPreviewDataList as $key => $row): ?>
                <tr>
                    <td>
                        <?php if ($row['処理ｽﾃｰﾀｽ'] === '100'): ?>
                            <div id="idPreviewDownloadButton_<?= h($key) ?>" class="previewDownloadButton">
                                <?php if ($this->isEdge()): ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['class' => 'imgDownload_pdf']) ?>
                                        　帳票ＤＬ
                                    </div>
                                    <input type="hidden" id="isEdge" value="true">
                                <?php else: ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['class' => 'imgDownload_pdf']) ?>
                                        　帳票表示
                                    </div>
                                    <input type="hidden" id="isEdge" value="false">
                                <?php endif; ?>
                                <input type="hidden" id="idDownloadFileName_<?= h($key) ?>"
                                       value="<?= $row['ﾌｧｲﾙ名'] ?>">
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= h($row['作成日時']) ?>
                    </td>
                    <td>
                        <?= h($row['実行ﾕｰｻﾞID']) ?>
                    </td>
                    <td>
                        <?= h($row['処理ステータステキスト']) ?>
                    </td>
                    <td>
                        <div class="moreInformation underline" id="idMoreInformation_<?= h($key) ?>">
                            検索設定参照
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" id="searchConditionInformation_<?= h($key) ?>" class="display-none">
                        <table class="searchConditionTable">
                            <?php foreach ($searchCriteriaDataList[$key] as $name => $criteria): ?>
                                <?php if ($name !== '店舗件数'): ?>
                                    <?php if (is_array($criteria)): ?>
                                        <?php if (count($criteria) > 0): ?>
                                            <tr>
                                                <td rowspan="<?= h($searchCriteriaDataList[$key]['店舗件数']) ?>"><?= h($name) ?></td>
                                                <td><?= h(array_shift($criteria)) ?></td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php elseif ($criteria !== ''): ?>
                                        <tr>
                                            <td><?= h($name) ?></td>
                                            <td><?= h($criteria) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php if (is_array($criteria)): ?>
                                        <?php foreach ($criteria as $tenpoName): ?>
                                            <tr>
                                                <td><?= h($tenpoName) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </table>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <input type="hidden" id="resultCode" name="resultCode" value="<?= h($resultCode) ?>">
</div>

