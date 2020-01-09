<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\PagingItem;
use APP\Controller\Food\Kintai\Tbr250Controller;
use App\View\AspitFoodView;

/**
 * 「警告者一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var bool          $isTenpo
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */
?>

<?php if (true): //TODO:明細データが1件以上存在する ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <div id="searchInfo"
             class="<?= (false) ? 'searchInfo-tenpo' : 'searchInfo-honbu'; //TODO:ログインでクラスを分岐 ?> base-color-border">
            <table class="meisaiHeaderTable">
                <tr>
                    <td>対象期間</td>
                    <td>：</td>
                    <td>2019年02月01日～2019年02月28日</td>
                </tr>
                <?php if (!$isTenpo): ?>
                    <tr>
                        <td>店舗名</td>
                        <td>：</td>
                        <td><?= $this->AspitFood->select('meisaiTenpoList', ['本部', '店舗1', '店舗2', '店舗3'], ['class' => 'width-full', 'val' => '']); ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($requestData['fcMode'] === FcMode::FC_SEE): ?>
                    <tr>
                        <td>企業(R)</td>
                        <td>：</td>
                        <td colspan="3"><?= h($requestData['selectedKigyoName']) ?></td>
                        <?= $this->AspitFood->hidden('hidHeaderKigyoName', ['val' => h($requestData['selectedKigyoName'])]); ?>
                    </tr>
                <?php elseif ($requestData['fcMode'] === FcMode::FC_SER): ?>
                    <tr>
                        <td>企業(E)</td>
                        <td>：</td>
                        <td colspan="3"><?= h($requestData['selectedKigyoName']) ?></td>
                        <?= $this->AspitFood->hidden('hidHeaderKigyoName', ['val' => h($requestData['selectedKigyoName'])]); ?>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>従業員区分</td>
                    <td>：</td>
                    <td>全員</td>
                    <?php if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE): ?>
                        <td>従業員</td>
                        <td>：</td>
                        <?php if ($requestData['employeeCode']): ?>
                            <td>ワークから取得した従業員名</td>
                        <?php else: ?>
                            <td><?= $this->AspitFood->select('meisaiShainList', ['田中', '阿部', '山田', '加藤'], ['class' => 'width-full', 'val' => '']); ?></td>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td>表示区分</td>
                    <td>：</td>
                    <td>勤怠</td>
                </tr>
                <tr>
                    <td>警告表示条件</td>
                    <td>：</td>
                    <td>全て</td>
                </tr>
            </table>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div class="flexbox-space-between">
                    <?php if (true): //TODO:現在ページ > 1 ?>
                        <div id="pagePrev" class="pagination-button text-button"><span
                                    class="pagination-symbol-prev"></span></div>
                    <?php endif; ?>
                    <?php if (true): //TODO:現在ページ < 合計ページ数 ?>
                        <div id="pageNext" class="pagination-button text-button"><span
                                    class="pagination-symbol-next"></span></div>
                    <?php endif; ?>
                    <?php if (true): //TODO:合計ページ数 > 1 ?>
                        <div id="outputAll" class="text-button command-button output-button">全データ出力</div>
                        <div id="outputSelected" class="text-button command-button output-button">選択データ出力</div>
                    <?php endif; ?>
                    <?php if (false): //TODO:合計ページ数 = 1 ?>
                        <div id="outputCurrent" class="text-button command-button output-button">データ出力</div>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <div class="flexbox-space-between">
                    <div id="Tbr020" class="text-button command-button transition-button">勤怠一覧表</div>
                    <div id="Tbr040" class="text-button command-button transition-button">勤怠集計表</div>
                </div>
            </div>
        </div>
        <?php if (true): //TODO:件数が1件以上のとき処理 ?>
            <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
            <div id="detailArea_loadMeisai">
                <table id="detailTable_loadMeisai" class="detail-table">
                    <thead>
                    <tr>
                        <?php if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE): ?>
                            <td>年月日</td>
                        <?php else: ?>
                            <td>氏名</td>
                        <?php endif; ?>
                        <td>警告内容</td>
                        <td>設定時間</td>
                        <td>超過時間</td>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE): ?>
                        <?php for ($index = 1; $index <= 3; $index++): //TODO:件数ループ ?>
                            <tr>
                                <td class="meisai-cell-nengappi">2019/02/10</td>
                                <td class="meisai-cell-warning">1日目～10日目までの時間外労働時間が設定時間超過</td>
                                <td class="meisai-cell-limit-time">30時間</td>
                                <td class="meisai-cell-overtime">2.5時間</td>
                            </tr>
                        <?php endfor ?>
                    <?php else: ?>
                        <?php for ($nengappiIndex = 1; $nengappiIndex <= 3; $nengappiIndex++): //TODO:年月日ループ ?>
                            <tr>
                                <td class="meisai-cell-nengappi" colspan="4">2019/02/10</td>
                            </tr>
                            <?php for ($index = 1; $index <= 2; $index++): //TODO:従業員名ループ ?>
                                <tr>
                                    <td class="meisai-cell-name">51 田中</td>
                                    <td class="meisai-cell-warning">1日目～10日目までの時間外労働時間が設定時間超過</td>
                                    <td class="meisai-cell-limit-time">30時間</td>
                                    <td class="meisai-cell-overtime">2.5時間</td>
                                </tr>
                            <?php endfor ?>
                        <?php endfor ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>