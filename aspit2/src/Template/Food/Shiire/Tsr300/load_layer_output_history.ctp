<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $workComType
 * @var int           $resultCode
 * @var String        $resultMessage
 * @var array         $selectRecordList
 * @var array         $outputListData
 * @var int           $status
 * @var boom          $ExistAllEigyoshoControlFlg
 */

?>

<div id="layerContainer_loadLayerOutputHistory">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div id="actionCloseLayer_loadLayerOutputHistory" class="layer-closer-1 toggle-criteria-button text-button">
            閉じる
        </div>
    </div>
    <div id="titleMassage" class="flexbox-flex-end">直近７日分を表示</div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerOutputHistory" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerOutputHistory" class="notice-message error-message"></span>
        </div>
    </div>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerOutputHistory', 'type' => 'post']); ?>
    <div id="detailArea_loadLayerOutputHistory">
        <label id="meisaiMassage" class="display-none">
            ※出力データが多い場合、処理に時間がかかる場合がございます。<br>
            　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。
        </label>
        <table id="detailTable_loadLayerOutputHistory" class="detail-table margin-top-5px margin-bottom-10px">
            <thead>
            <tr>
                <td class="width-120px">
                    <div class="center-text">実行日時
                </td>
                <td class="min-width-60px width-60px">
                    <div class="center-text word-break-keep-all">実行 ユーザID
                </td>
                <td class="width-120px">
                    <div class="center-text">処理ステータス
                </td>
                <td class="width-65px">
                    <div class="center-text">納品日
                </td>
                <?php if ($workComType !== UserType::SHIIRE) : ?>
                    <td class="width-50px">
                        <div class="center-text word-break-keep-all">未締め データ
                    </td>
                <?php endif; ?>
                <?php if ($ExistAllEigyoshoControlFlg) : ?>
                    <td class="min-width-70px">
                        <div class="center-text">営業所名
                    </td>
                <?php endif; ?>
                <?php if ($workComType === UserType::SHIIRE) : ?>
                    <td class="min-width-70px">
                        <div class="center-text">企業名
                    </td>
                <?php endif; ?>
                <?php if ($workComType !== UserType::TENPO) : ?>
                    <td class="min-width-70px">
                        <div class="center-text">店舗名
                    </td>
                <?php endif; ?>
                <td class="min-width-70px">
                    <div class="center-text">部門名
                </td>
                <?php if ($workComType !== UserType::SHIIRE) : ?>
                    <td class="min-width-70px">
                        <div class="center-text">仕入先名
                    </td>
                <?php endif; ?>
                <?php if ($selectRecordList['検収記録表_利用区分'] > 0) : ?>
                    <td class="width-80px">
                        <div class="center-text">検収記録表
                    </td>
                <?php endif; ?>
                <?php if ($selectRecordList['検収記録表兼納品書_利用区分'] > 0) : ?>
                    <td class="width-80px">
                        <div class="center-text word-break-keep-all">検収記録表 兼納品書
                    </td>
                <?php endif; ?>
                <?php if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0) : ?>
                    <td class="width-80px">
                        <div class="center-text word-break-keep-all">納品明細書（単票）
                    </td>
                <?php endif; ?>
                <?php if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0) : ?>
                    <td class="width-80px">
                        <div class="center-text word-break-keep-all">納品明細書（４伝票）
                    </td>
                <?php endif; ?>
                <td class="width-60px min-width-60px">
                    <div class="center-text">詳細情報</div>
                </td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($outputListData as $key => $row): ?>
                <tr>
                    <td class="width-120px">
                        <div class="center-text"><?= h($row['作成日時']) ?></div>
                    </td>
                    <td class="width-auto">
                        <div class="center-text"><?= h($row['実行ユーザID']) ?></div>
                    </td>
                    <td class="width-auto">
                        <div class="center-text <?= h(($row['処理ステータス名'] === '異常終了' || $row['処理ステータス名'] === '時間切れ') ? 'text-red' : '') ?>">
                            <?= h($row['処理ステータス名']) ?>
                        </div>
                    </td>
                    <td class="width-65px">
                        <div class="center-text"><?= h($row['選択納品日']) ?></div>
                    </td>
                    <?php if ($workComType !== UserType::SHIIRE) : ?>
                        <td class="width-60px">
                            <div class="center-text">
                                <?php if ($row['選択未締めデータ表示フラグ'] === '1') : ?>
                                    含む
                                <?php else : ?>
                                    含まない
                                <?php endif; ?>
                            </div>
                        </td>
                    <?php endif; ?>
                    <?php if ($ExistAllEigyoshoControlFlg) : ?>
                        <td class="width-auto">
                            <div class="left-text"><?= h($row['選択営業所名']) ?></td>
                    <?php endif; ?>
                    <?php if ($workComType === UserType::SHIIRE) : ?>
                        <td class="width-auto">
                            <div class="left-text"><?= h($row['選択企業名']) ?></td>
                    <?php endif; ?>
                    <?php if ($workComType !== UserType::TENPO) : ?>
                        <td class="width-auto">
                            <div class="left-text"><?= h($row['選択店舗名']) ?></td>
                    <?php endif; ?>
                    <td class="width-auto">
                        <div class="left-text"><?= h($row['選択部門名']) ?></td>
                    <?php if ($workComType !== UserType::SHIIRE) : ?>
                        <td class="width-auto">
                            <div class="left-text"><?= h($row['選択仕入先名']) ?></td>
                    <?php endif; ?>
                    <?php if ($selectRecordList['検収記録表_利用区分'] > 0) : ?>
                        <td class="width-80px">
                            <?php if ($row['処理ステータス'] >= 100 && $row['検収記録表_PDF有無区分'] === '1'): ?>
                                <div id="pdfButton-検収記録表_PDF有無区分" class="pdf-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfImage', 'class' => 'execKubun']) ?>
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfGrayImage', 'class' => 'execKubun display-none', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="shoriId" value="<?= h($row['処理ID']) ?>"/>
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['検収記録表_ファイル名']) ?>"/>
                                </div>
                            <?php elseif ($row['処理ステータス'] >= 100 && $row['検収記録表_PDF有無区分'] === '2'): ?>
                                <div id="pdfButton-検収記録表_PDF有無区分" class="pdf-gray-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['class' => 'execKubun', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['検収記録表_ファイル名']) ?>"/>
                                </div>
                            <?php endif; ?>
                        </td>
                        <input type="hidden" id="検収記録表_保存先ファイルパス_<?= $key ?>" value="<?= h($row['検収記録表_保存先ファイルパス']) ?>"/>
                    <?php endif; ?>
                    <?php if ($selectRecordList['検収記録表兼納品書_利用区分'] > 0) : ?>
                        <td class="width-80px">
                            <?php if ($row['処理ステータス'] >= 100 && $row['検収記録表兼納品書_PDF有無区分'] === '1'): ?>
                                <div id="pdfButton-検収記録表兼納品書_PDF有無区分" class="pdf-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfImage', 'class' => 'execKubun']) ?>
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfGrayImage', 'class' => 'execKubun display-none', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="shoriId" value="<?= h($row['処理ID']) ?>"/>
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['検収記録表兼納品書_ファイル名']) ?>"/>
                                </div>
                            <?php elseif ($row['処理ステータス'] >= 100 && $row['検収記録表兼納品書_PDF有無区分'] === '2'): ?>
                                <div id="pdfButton-検収記録表兼納品書_PDF有無区分" class="pdf-gray-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['class' => 'execKubun', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['検収記録表兼納品書_ファイル名']) ?>"/>
                                </div>
                            <?php endif; ?>

                        </td>

                        <input type="hidden" id="検収記録表兼納品書_保存先ファイルパス_<?= $key ?>" value="<?= h($row['検収記録表兼納品書_保存先ファイルパス']) ?>"/>
                    <?php endif; ?>
                    <?php if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0) : ?>
                        <td class="width-80px">
                            <?php if ($row['処理ステータス'] >= 100 && $row['納品明細書単票_PDF有無区分'] === '1'): ?>
                                <div id="pdfButton-納品明細書単票_PDF有無区分" class="pdf-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfImage', 'class' => 'execKubun']) ?>
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfGrayImage', 'class' => 'execKubun display-none', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="shoriId" value="<?= h($row['処理ID']) ?>"/>
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['納品明細書単票_ファイル名']) ?>"/>
                                </div>
                            <?php elseif ($row['処理ステータス'] >= 100 && $row['納品明細書単票_PDF有無区分'] === '2'): ?>
                                <div id="pdfButton-納品明細書単票_PDF有無区分" class="pdf-gray-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['class' => 'execKubun', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['納品明細書単票_ファイル名']) ?>"/>
                                </div>
                            <?php endif; ?>
                        </td>

                        <input type="hidden" id="納品明細書単票_保存先ファイルパス_<?= $key ?>" value="<?= h($row['納品明細書単票_保存先ファイルパス']) ?>"/>
                    <?php endif; ?>
                    <?php if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0) : ?>
                        <td class="width-80px">
                            <?php if ($row['処理ステータス'] >= 100 && $row['納品明細書4伝票_PDF有無区分'] === '1'): ?>
                                <div id="pdfButton-納品明細書4伝票_PDF有無区分" class="pdf-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfImage', 'class' => 'execKubun']) ?>
                                    <?= $this->AspitFood->pdfIcon(['id' => 'pdfGrayImage', 'class' => 'execKubun display-none', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="shoriId" value="<?= h($row['処理ID']) ?>"/>
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['納品明細書4伝票_ファイル名']) ?>"/>
                                </div>
                            <?php elseif ($row['処理ステータス'] >= 100 && $row['納品明細書4伝票_PDF有無区分'] === '2'): ?>
                                <div id="pdfButton-納品明細書4伝票_PDF有無区分" class="pdf-gray-button text-button center-text">
                                    <?= $this->AspitFood->pdfIcon(['class' => 'execKubun', 'gray' => true]) ?>
                                    帳票表示
                                    <input type="hidden" id="pdf_fileName" value="<?= h($row['納品明細書4伝票_ファイル名']) ?>"/>
                                </div>
                            <?php endif; ?>
                        </td>
                        <input type="hidden" id="納品明細書4伝票_保存先ファイルパス_<?= $key ?>" value="<?= h($row['納品明細書4伝票_保存先ファイルパス']) ?>"/>
                    <?php endif; ?>
                    <td class="width-60px min-width-60px">
                        <div id="detailOutput" class="center-text link-text">
                            <?= h($row['詳細情報']) ?>
                            <input type="hidden" id="shoriId" value="<?= h($row['処理ID']) ?>"/>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <label id="detailMessage_loadLayerOutputHistory" class="text-red">
            ※補足：処理ステータスの内容について<br>
            　　「時間切れ」：アクセスが集中しているか、処理に時間がかかっている可能性があります。条件を絞って再度実行してください。
        </label>
    </div>
    <?= $this->AspitFood->formEnd(); ?>

    <?php if ($this->isEdge()): ?>
        <input type="hidden" id="isEdge" value="true"/>
    <?php else: ?>
        <input type="hidden" id="isEdge" value="false"/>
    <?php endif; ?>
    <input type="hidden" id="status" value="<?= h($status) ?>"/>
    <input type="hidden" id="resultCode_loadLayerOutputHistory" value="<?= h($resultCode) ?>"/>
    <input type="hidden" id="resultMessage_loadLayerOutputHistory" value="<?= h($resultMessage) ?>"/>
</div>
