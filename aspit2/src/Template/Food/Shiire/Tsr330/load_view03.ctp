<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchLog
 * @var mixed[]       $searchCondition
 * @var string        $maxCountView03
 * @var string        $commandType
 * @var int           $resultCodeView03
 * @var bool          $taxCalcGetsudoChangedShiiresakiExistFlg
 */
?>
<div id="view03LayerContainer">
    <div class="flexbox-space-between">
        <div class="title-main">出力履歴</div>
        <div>
            <div id="actionCloseLayer" class="layer-closer-1 toggle-criteria-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="periodMessage"><br>直近１日分を表示</div>
    <?php if ($commandType === "1" || $commandType === "2"): ?>
        <div id="view03MessageContainerProcess">
            <div class="flexbox-left">
                <span id="view03MessageTextProcess">※出力データが大きい場合は処理に時間がかかる場合がございます。<br>　時間を置いていただき、後程画面右上の「出力履歴」からダウンロードしていただくことも可能です。</span>
            </div>
        </div>
    <?php endif; ?>
    <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
    <?= $this->Form->create(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
    <div id="view03Meisai">
        <table id="detailTableTSR330_outputLog" class="detail-table output-log-table">
            <thead>
            <tr>
                <td>帳票</td>
                <td>ﾌﾟﾚﾋﾞｭｰ/ﾀﾞｳﾝﾛｰﾄﾞ</td>
                <td>実行日時</td>
                <td>実行ユーザＩＤ</td>
                <td>処理ステータス</td>
                <td>詳細情報</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($searchLog as $key1 => $row1): ?>
                <tr>
                    <td>
                        <?php if ($row1['帳票タイプ'] === "1"): ?>
                            <span>買掛元帳</span>
                        <?php else: ?>
                            <span>仕入帳</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row1['処理ステータス'] === "100"): ?>
                            <?php if ($row1['実行区分'] === '2'): ?>
                                <?php if ($this->isEdge()): ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                        　帳票ＤＬ
                                        <input type="hidden" class="fileName-pdf" value="<?= $row1['ファイル名'] ?>"/>
                                        <input type="hidden" id="isEdge" value="true">
                                    </div>
                                <?php else: ?>
                                    <div class="preview-download-button text-button command-pdf">
                                        <?= $this->AspitFood->pdfIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                        　帳票表示
                                        <input type="hidden" class="fileName-pdf" value="<?= $row1['ファイル名'] ?>"/>
                                        <input type="hidden" id="isEdge" value="false">
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($row1['実行区分'] === '3'): ?>
                                <div class="preview-download-button text-button command-csv">
                                    <?= $this->AspitFood->csvIcon(['id' => 'execKubun_' . $key1, 'class' => 'execKubun']) ?>
                                    　CSVＤＬ
                                    <input type="hidden" class="fileName-csv" value="<?= $row1['ファイル名'] ?>"/>
                                </div>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span><?= h($row1['作成日時']) ?></span>
                    </td>
                    <td>
                        <span><?= h($row1['実行ユーザID']) ?></span>
                    </td>
                    <td>
                        <span><?= h($row1['処理ステータス名']) ?></span>
                    </td>
                    <td>
                        <span id="<?= $key1 ?>" class="link-text">検索設定参照</span>
                    </td>
                </tr>
                <?php if ($key1 % 2): ?>
                    <tr id="searchCondition_<?= $key1 ?>" class="display-none output-log-line-even">
                <?php else: ?>
                    <tr id="searchCondition_<?= $key1 ?>" class="display-none output-log-line-odd">
                <?php endif; ?>
                <td colspan="6">
                    <table class="detail-table search-condition-table">
                        <?php foreach ($searchCondition as $key2 => $row2): ?>
                            <?php if ($row1['処理ID'] === $row2['処理ID']): ?>
                                <tr>
                                    <td>
                                        <span><?= h($row2['検索条件名']) ?></span>
                                    </td>
                                    <td>
                                        <span><?= h($row2['検索条件値']) ?></span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </table>
                </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div id="countOverCaution">
            <br>※補足：処理ステータスの内容について
            <br>　　「出力件数オーバー」：出力件数が規定(<?= $maxCountView03 ?>件)を超えています。
            <br>　　「時間切れ」：アクセスが集中しているか、処理に時間がかかっている可能性があります。
            <br>　いずれの場合も、条件を絞って再度実行してください。
        </div>
    </div>
    <?php if ($searchLog && $taxCalcGetsudoChangedShiiresakiExistFlg): ?>
        <div id="MsgMeisaiKingakuNonDisplay">
            ※軽減税率開始後かつ消費税計算方法切替前で企業仕入先マスタの消費税計算方法区分と<br/>
            　異なる消費税区分の商品の場合、明細の金額は非表示となります。
        </div>
    <?php endif; ?>
    <?= $this->Form->end(); ?>
</div>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<input type="hidden" name="fileName" id="fileName">
<input type="hidden" name="isFileServer" id="isFileServer">
<?= $this->Form->end(); ?>
<input type="hidden" id="resultCodeView03" value="<?= h($resultCodeView03) ?>"/>

<?php /*▼▼▼ 以降はメッセージコンテンツ部分 ▼▼▼*/ ?>
<div id="view03MessageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="view03MessageText" class="notice-message"></span>
    </div>
</div>
