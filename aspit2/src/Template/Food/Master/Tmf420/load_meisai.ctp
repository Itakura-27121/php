<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\PagingItem;
use App\Controller\Food\Master\Item\Tmf420StatusDefine;
use App\View\AspitFoodView;

/**
 * 「食材承認一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $requestData
 * @var bool          $isCheckMode
 * @var bool          $maxTankaNum
 * @var array         $kigyoMasterSetting
 * @var bool          $chubunruiExists
 * @var array         $daibunruiList
 * @var bool          $existCheck
 * @var string        $fcmode
 *
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.11.26 No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 23.12.4  V2A9-98  食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version Rev 25.8.7 V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 高柳
 */

//大分類セレクトの<option>
$daibunruiOptions = [];
$daibunruiOptions[0] = '選択してください';
foreach ($daibunruiList as $item) {
    $daibunruiOptions[$item['code']] = $item['name'];
}


$fixedHead = 'rows: 3; cols: 1; body-header-id:commandContainer; box-shadow:0 0 0 0;';
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="divSearchFrame adjustment-for-meisai">
        <div id="meisai_caption">文字が赤色になっている個所は、仕入先様が変更された項目になります。</div>
        <label class="cell_field shokuzai-cell-normal"></label><span class="cell_span">：&nbsp;&nbsp; 未承認</span>
        <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
            <label class="cell_field shokuzai-cell-approved-1st"></label>
            <span class="cell_span">：&nbsp;&nbsp; 一次承認済</span>
        <?php endif; ?>
        <label class="cell_field shokuzai-cell-available"></label><span class="cell_span">：&nbsp;&nbsp; 使用可能食材</span>
        <label class="cell_field shokuzai-cell-prohibited"></label><span class="cell_span">：&nbsp;&nbsp; 使用不可食材</span>
        <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
            <label class="cell_field shokuzai-cell-remanded"></label><span class="cell_span">：&nbsp;&nbsp; 差し戻し</span>
        <?php endif; ?>
        <label class="cell_field shokuzai-cell-rejected"></label><span class="cell_span">：&nbsp;&nbsp; 却下</span>
        <label class="cell_field shokuzai-cell-processing"></label><span class="cell_span">：&nbsp;&nbsp; 承認処理中</span>
    </div>

    <div id="paginationArea_loadMeisai" class="flexbox-space-between adjustment-for-meisai">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>

    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <?php
                $colCount = 12;
                if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0') {
                    $colCount += 1;
                }
                if ($kigyoMasterSetting['食の安心情報ｻｰﾋﾞｽ使用区分'] > '0') {
                    $colCount += 1;
                }
                if ($fcmode === FcMode::SVR) {
                    $colCount += 3;
                }
                ?>
                <td class="first-value" colspan="<?= h($colCount) ?>"></td>
                <?php if ($maxTankaNum >= 2): ?>
                    <td class="second-value" colspan="5">2価</td>
                <?php endif; ?>
                <?php if ($maxTankaNum >= 3): ?>
                    <td class="third-value" colspan="5">3価</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td>ｽﾃｰﾀｽ</td>
                <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                    <td>承認ｽﾃｰﾀｽ</td>
                <?php endif; ?>
                <td>変更日</td>
                <td>取扱開始日</td>
                <td>企相</td>
                <?php if ($fcmode === FcMode::SVR): ?>
                    <td>企業ｺｰﾄﾞ</td>
                    <td>仕入先ｺｰﾄﾞ</td>
                    <td>企業食材ｺｰﾄﾞ</td>
                <?php else: ?>
                    <td>企業食材ｺｰﾄﾞ</td>
                    <td>企業食材名</td>
                <?php endif; ?>
                <td colspan="<?= $chubunruiExists && $fcmode === FcMode::SVR ? 2 : 1 ?>">規格</td>
                <td>単価単位</td>
                <td>発注入数</td>
                <td>本部単価</td>
                <td>店舗単価</td>
                <td>単価適用区分</td>
                <?php if ($kigyoMasterSetting['食の安心情報ｻｰﾋﾞｽ使用区分'] > '0' && $fcmode !== FcMode::SVR): ?>
                    <td rowspan="2">商品<br>情報</td>
                <?php endif; ?>
                <?php if ($maxTankaNum >= 2): ?>
                    <td>単価単位</td>
                    <td>発注入数</td>
                    <td>本部単価</td>
                    <td>店舗単価</td>
                    <td>単価適用区分</td>
                <?php endif; ?>
                <?php if ($maxTankaNum >= 3): ?>
                    <td>単価単位</td>
                    <td>発注入数</td>
                    <td>本部単価</td>
                    <td>店舗単価</td>
                    <td>単価適用区分</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td>更新</td>
                <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                    <td>承認ﾙｰﾄ</td>
                <?php endif; ?>
                <td>更新日</td>
                <td>取扱終了日</td>
                <td>仕相</td>
                <?php if ($fcmode === FcMode::SVR): ?>
                    <td>企業名</td>
                    <td>仕入先名</td>
                    <td>企業食材名</td>
                <?php else: ?>
                    <td>仕入先名</td>
                <?php endif; ?>
                <td colspan="<?= $chubunruiExists || $fcmode === FcMode::SVR ? 1 : 2 ?>"
                    <?php if ($fcmode === FcMode::SVR) : ?>
                        class="daibunrui_svr"
                    <?php endif; ?>>大分類
                </td>
                <?php if ($chubunruiExists): ?>
                    <td<?php if ($fcmode === FcMode::SVR) : ?>
                        class="chubunrui_svr"
                    <?php endif; ?>>中分類
                    </td>
                <?php endif; ?>
                <td>発注単位</td>
                <td>新単価開始日</td>
                <td>本部新単価</td>
                <td>店舗新単価</td>
                <td>新単価適用区分</td>
                <?php if ($maxTankaNum >= 2): ?>
                    <td>発注単位</td>
                    <td>新単価開始日</td>
                    <td>本部新単価</td>
                    <td>店舗新単価</td>
                    <td>新単価適用区分</td>
                <?php endif; ?>
                <?php if ($maxTankaNum >= 3): ?>
                    <td>発注単位</td>
                    <td>新単価開始日</td>
                    <td>本部新単価</td>
                    <td>店舗新単価</td>
                    <td>新単価適用区分</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                //・行の背景色の決定
                $colorClass = Tmf420StatusDefine::statusColorClassFunc($row, $kigyoMasterSetting['食材承認ルート設定使用段階']);

                //・企相・仕相を結合するかどうか
                if ($row['相場品区分'] === $row['仕入先相場品区分']) {
                    $isSoubahinKubunMerge = true;
                } else {
                    if ($row['ステータス'] === Tmf420StatusDefine::DB_STATUS_UNAPPROVED_UPDATE) {
                        $isSoubahinKubunMerge = false;
                    } else {
                        $isSoubahinKubunMerge = true;
                    }
                }

                // 商品情報の表示
                $isFDBData = ($row['FDB業者コード'] || $row['メーカーコード'] || $row['メーカープライベートコード'] ||
                    $row['共通商品コード'] || $row['ITFコード'] || $row['登録フラグ']);
                ?>
                <tr class="<?= h($colorClass); ?>">
                    <?php /* ★★★★★　１行目　★★★★★ */ ?>
                    <td class="table-cell-center">
                        <?php /* ｽﾃｰﾀｽ */ ?>
                        <?= Tmf420StatusDefine::statusNameFunc($row['ステータス'], $row['処理中ﾌﾗｸﾞ'], $kigyoMasterSetting['食材承認確認機能_使用有無']); ?>
                        <?= $this->AspitFood->hidden('key', ['val' => $key]); ?>
                    </td>
                    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                        <?php /* 承認ｽﾃｰﾀｽ */ ?>
                        <td class="table-cell-center"><?= Tmf420StatusDefine::shoninStatusNameFunc($row['ステータス']); ?></td>
                    <?php endif; ?>
                    <td class="table-cell-center"><?= h($row['変更日_text']); ?></td>
                    <td class="table-cell-center <?= h($row['取扱開始日_class']); ?> table-cell-center"><?= h($row['取扱開始日_text']); ?></td>
                    <?php if ($isSoubahinKubunMerge): ?>
                        <td class="table-cell-center" rowspan="2"><?= h($row['仕相_text']); ?></td>
                    <?php else: ?>
                        <td class="text-difference table-cell-center"><?= h($row['企相_text']); ?></td>
                    <?php endif; ?>
                    <?php if ($fcmode === FcMode::SVR): ?>
                        <td>
                            <?= h($row['企業CD']); ?>
                            <?= $this->AspitFood->hidden('kigyoCode_' . $key, ['val' => $row['企業CD']]); ?>
                        </td>
                        <td><?= h($row['仕入先CD']); ?></td>
                    <?php endif; ?>
                    <td>
                        <?php if (Tmf420StatusDefine::isShokuzaiLink($row, $isCheckMode)): ?>
                            <?php if ($row['企業食材CD'] === '' && $row['企業食材名_text'] === '' && $row['企業食材ｶﾅ名称_仕入先'] === ''): ?>
                                <?php /* 企業食材ｺｰﾄﾞ（「未設定」リンク表示） */ ?>
                                <span class="shokuzai-link link-text">未設定</span>
                            <?php elseif ($row['企業食材CD'] === ''): ?>
                                <?php if ($row['自動付番区分'] === ShokuzaiRuleMaster::AUTO_NUMBER_RANGE): ?>
                                    <?php /* 企業食材ｺｰﾄﾞ（使用コード範囲にしたがって自動付番） */ ?>
                                    （自動付番）
                                    <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                                <?php elseif ($row['自動付番区分'] === ShokuzaiRuleMaster::AUTO_NUMBER_PREFIX): ?>
                                    <?php /* 企業食材ｺｰﾄﾞ（頭文字 + 業者食材コード で自動付番） */ ?>
                                    <?= h(Tmf420StatusDefine::getAutoNumber($row)); ?>
                                    <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                    <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                                <?php else: ?>
                                    <?php /* 企業食材ｺｰﾄﾞ（テキストフィールド） */ ?>
                                    <?= h(Tmf420StatusDefine::getKigyoCodePrefix($row)); ?>
                                    <?= $this->AspitFood->text('shokuzaiCode_' . $key,
                                        Tmf420StatusDefine::getKigyoCodeMaxLength($row),
                                        ['class' => 'alphabet', 'val' => h($row['入力企業食材CD'])]); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php /* 企業食材ｺｰﾄﾞ（リンク表示） */ ?>
                                <span class="shokuzai-link link-text"><?= h($row['企業食材CD']); ?></span>
                                <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                                <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php /* 企業食材ｺｰﾄﾞ（ラベル表示） */ ?>
                            <?= h($row['企業食材CD']); ?>
                            <?= $this->AspitFood->hidden('shokuzaiCode_' . $key, ['val' => $row['企業食材CD']]); ?>
                            <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['仕入先食材CD']]); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($fcmode !== FcMode::SVR): ?>
                        <td class="<?= h($row['企業食材名_class']); ?>">
                            <?php /* 企業食材名 */ ?>
                            <?php if (Tmf420StatusDefine::isShokuzaiLink($row, $isCheckMode)): ?>
                                <span class="shokuzai-link link-text"><?= h($row['企業食材名_text']); ?></span>
                            <?php else: ?>
                                <?= h($row['企業食材名_text']); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td colspan="<?= $chubunruiExists && $fcmode === FcMode::SVR ? 2 : 1 ?>"><?= h($row['規格']); ?></td>
                    <td class="<?= h($row['単価単位_class']); ?> table-cell-center"><?= h($row['単価単位']); ?></td>
                    <td class="<?= h($row['発注入数_class']); ?> table-cell-right"><?= h($row['発注入数']); ?></td>
                    <td class="<?= h($row['本部単価_class']); ?> table-cell-right"><?= h($row['本部単価']); ?></td>
                    <td class="<?= h($row['店舗単価_class']); ?> table-cell-right"><?= h($row['店舗単価_calc']); ?></td>
                    <td class="table-cell-right"><?= h($row['店舗単価']) . h($row['単価適用区分_text']); ?></td>
                    <?php if ($kigyoMasterSetting['食の安心情報ｻｰﾋﾞｽ使用区分'] > 0 && $fcmode !== FcMode::SVR): ?>
                        <td rowspan="2" class="table-cell-center">
                            <?php /* 商品情報 */ ?>
                            <?php if ($isFDBData): ?>
                                <div class="flexbox-center">
                                    <div class="fdb-link request-action-button text-button"
                                         data-kigyo-code="<?= h($this->getAspitSession()->workComCode()); ?>"
                                         data-gyosha-code="<?= h($row['FDBFLG'] ? 0 : $row['FDB業者コード']); ?>"
                                         data-maker-code="<?= h($row['メーカーコード']); ?>"
                                         data-maker-private-code="<?= h($row['メーカープライベートコード']); ?>"
                                         data-common-code="<?= h($row['共通商品コード']); ?>"
                                         data-itf-code="<?= h($row['ITFコード']); ?>"
                                         data-registration-flag="<?= h($row['登録フラグ']); ?>"
                                         data-secret-quality-flag="<?= h($row['品質非公開フラグ設定']); ?>"
                                         data-secret-price-flag="<?= h($row['価格非公開フラグ設定']); ?>">
                                        品質情報
                                    </div>
                                </div>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($maxTankaNum >= 2): ?>
                        <td class="<?= h($row['2価単価単位_class']); ?> table-cell-center"><?= h($row['2価単価単位']); ?></td>
                        <td class="<?= h($row['2価発注入数_class']); ?> table-cell-right"><?= h($row['2価発注入数']); ?></td>
                        <td class="<?= h($row['2価本部単価_class']); ?> table-cell-right"><?= h($row['2価本部単価']); ?></td>
                        <td class="<?= h($row['2価店舗単価_class']); ?> table-cell-right"><?= h($row['2価店舗単価_calc']); ?></td>
                        <td class="table-cell-right"><?= h($row['2価店舗単価']) . h($row['2価単価適用区分_text']); ?></td>
                    <?php endif; ?>
                    <?php if ($maxTankaNum >= 3): ?>
                        <td class="<?= h($row['3価単価単位_class']); ?> table-cell-center"><?= h($row['3価単価単位']); ?></td>
                        <td class="<?= h($row['3価発注入数_class']); ?> table-cell-right"><?= h($row['3価発注入数']); ?></td>
                        <td class="<?= h($row['3価本部単価_class']); ?> table-cell-right"><?= h($row['3価本部単価']); ?></td>
                        <td class="<?= h($row['3価店舗単価_class']); ?> table-cell-right"><?= h($row['3価店舗単価_calc']); ?></td>
                        <td class="table-cell-right"><?= h($row['3価店舗単価']) . h($row['3価単価適用区分_text']); ?></td>
                    <?php endif; ?>
                </tr>
                <tr class="<?= h($colorClass); ?>">
                    <?php /* ★★★★★　２行目　★★★★★ */ ?>
                    <td class="table-cell-center">
                        <?php /* 更新 */ ?>
                        <?= $this->AspitFood->hidden('shokuzaiID_' . $key, ['val' => $row['食材ID']]); ?>
                        <?= $this->AspitFood->checkbox('check_' . $key,
                            ['id'       => 'check_' . $key,
                             'class'    => 'check',
                             'checked'  => $row['処理対象ﾌﾗｸﾞ'],
                             'disabled' => Tmf420StatusDefine::isUpdateCheckboxDisabled($row, $isCheckMode),
                            ]); ?>
                    </td>
                    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
                        <?php /* 承認ﾙｰﾄ */ ?>
                        <td class="<?= h($row['食材承認ルート_class']); ?> table-cell-left"><?= h($row['食材承認ﾙｰﾄ名']); ?></td>
                    <?php endif; ?>
                    <td class="table-cell-center"><?= h($row['企業反映日付']); ?></td>
                    <td class="table-cell-center <?= h($row['取扱終了日_class']); ?> table-cell-center"><?= h($row['取扱終了日_text']); ?></td>
                    <?php if (!$isSoubahinKubunMerge): ?>
                        <td class="text-difference table-cell-center"><?= h($row['仕相_text']); ?></td>
                    <?php endif; ?>
                    <?php if ($fcmode === FcMode::SVR): ?>
                        <td><?= h($row['企業略称']); ?></td>
                    <?php endif; ?>
                    <td>
                        <?= h($row['仕入先略称']); ?>
                        <?= $this->AspitFood->hidden('shiiresakiCode_' . $key, ['val' => $row['仕入先CD']]); ?>
                    </td>
                    <?php if ($fcmode === FcMode::SVR): ?>
                        <td class="<?= h($row['企業食材名_class']); ?>">
                            <?php /* 企業食材名 */ ?>
                            <?php if (Tmf420StatusDefine::isShokuzaiLink($row, $isCheckMode)): ?>
                                <span class="shokuzai-link-next-row link-text"><?= h($row['企業食材名_text']); ?></span>
                            <?php else: ?>
                                <?= h($row['企業食材名_text']); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="<?= h($row['大分類_class']); ?>" colspan="<?= $chubunruiExists || $fcmode === FcMode::SVR ? 1 : 2 ?>">
                        <?php if (Tmf420StatusDefine::isDaibunruiIsSelectable($row, $isCheckMode)): ?>
                            <?php if ($fcmode === FcMode::SVR): ?>
                                <?php /* SVRの場合は大分類がセレクト表示の場合は、行単位で取得 */ ?>
                                <?= $this->AspitFood->select('daibunrui_' . h($key), [], ['class' => 'daibunrui width-full']) ?>
                                <?= $this->AspitFood->hidden('daibunrui_default_' . $key, ['val' => $row['選択大分類CD']]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->select('daibunrui_' . h($key), $daibunruiOptions,
                                    ['class' => 'width-full', 'multiple' => false, 'val' => $row['選択大分類CD']]) ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?= h($row['大分類_text']); ?>
                            <?= $this->AspitFood->hidden('daibunrui_' . $key, ['val' => $row['大分類CD']]); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($chubunruiExists): ?>
                        <td class="<?= h($row['中分類_class']); ?>">
                            <?php if (Tmf420StatusDefine::isChubunruiIsSelectable($row, $isCheckMode)): ?>
                                <?= $this->AspitFood->select('chubunrui_' . h($key), [], ['class' => 'chubunrui width-full']) ?>
                                <?= $this->AspitFood->hidden('chubunrui_default_' . $key, ['val' => $row['選択中分類CD']]); ?>
                            <?php else: ?>
                                <?= h($row['中分類_text']); ?>
                                <?= $this->AspitFood->hidden('chubunrui_' . $key, ['val' => $row['中分類CD']]); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="<?= h($row['発注単位_class']); ?> table-cell-center"><?= h($row['発注単位']); ?></td>
                    <td class="<?= h($row['新単価開始日_class']); ?> table-cell-center"><?= h($row['新単価開始日_text']); ?></td>
                    <td class="<?= h($row['本部新単価_class']); ?> table-cell-right"><?= h($row['本部新単価']); ?></td>
                    <td class="<?= h($row['店舗新単価_class']); ?> table-cell-right"><?= h($row['店舗新単価_calc']); ?></td>
                    <td class="table-cell-right"><?= h($row['店舗新単価']) . h($row['新単価適用区分_text']); ?></td>
                    <?php if ($maxTankaNum >= 2): ?>
                        <td class="<?= h($row['2価発注単位_class']); ?> table-cell-center"><?= h($row['2価発注単位']); ?></td>
                        <td class="<?= h($row['新単価開始日_class']); ?> table-cell-center"><?= h($row['2価新単価開始日_text']); ?></td>
                        <td class="<?= h($row['2価本部新単価_class']); ?> table-cell-right"><?= h($row['2価本部新単価']); ?></td>
                        <td class="<?= h($row['2価店舗新単価_class']); ?> table-cell-right"><?= h($row['2価店舗新単価_calc']); ?></td>
                        <td class="table-cell-right"><?= h($row['2価店舗新単価']) . h($row['2価新単価適用区分_text']); ?></td>
                    <?php endif; ?>
                    <?php if ($maxTankaNum >= 3): ?>
                        <td class="<?= h($row['3価発注単位_class']); ?> table-cell-center"><?= h($row['3価発注単位']); ?></td>
                        <td class="<?= h($row['新単価開始日_class']); ?> table-cell-center"><?= h($row['3価新単価開始日_text']); ?></td>
                        <td class="<?= h($row['3価本部新単価_class']); ?> table-cell-right"><?= h($row['3価本部新単価']); ?></td>
                        <td class="<?= h($row['3価店舗新単価_class']); ?> table-cell-right"><?= h($row['3価店舗新単価_calc']); ?></td>
                        <td class="table-cell-right"><?= h($row['3価店舗新単価']) . h($row['3価新単価適用区分_text']); ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] !== '2'): ?>
        <input type="hidden" name="status" value="<?= h($requestData['status']) ?>"/>
        <input type="hidden" name="onlyEndDateUpdate" value="<?= h($requestData['onlyEndDateUpdate']) ?>"/>
        <input type="hidden" name="expectEndDateUpdate" value="<?= h($requestData['expectEndDateUpdate']) ?>"/>
    <?php endif; ?>
    <input type="hidden" name="statusHistory" value="<?= h($requestData['statusHistory']) ?>"/>
    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
        <input type="hidden" name="isYet" value="<?= h($requestData['isYet']) ?>"/>
        <input type="hidden" name="isAlready" value="<?= h($requestData['isAlready']) ?>"/>
        <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
            <input type="hidden" name="isShoninAndNotChecked"
                   value="<?= h($requestData['isShoninAndNotChecked']) ?>"/>
        <?php endif; ?>
        <input type="hidden" name="isShonin" value="<?= h($requestData['isShonin']) ?>"/>
        <input type="hidden" name="isRemand" value="<?= h($requestData['isRemand']) ?>"/>
        <input type="hidden" name="isReject" value="<?= h($requestData['isReject']) ?>"/>
        <?php if ($kigyoMasterSetting['食材承認確認機能_使用有無']): ?>
            <input type="hidden" name="isShoninAndChecked" value="<?= h($requestData['isShoninAndChecked']) ?>"/>
        <?php endif; ?>
        <input type="hidden" name="notShonin" value="<?= h($requestData['notShonin']) ?>"/>
        <input type="hidden" name="onlyEndDateUpdate" value="<?= h($requestData['onlyEndDateUpdate']) ?>"/>
        <input type="hidden" name="expectEndDateUpdate" value="<?= h($requestData['expectEndDateUpdate']) ?>"/>
    <?php endif; ?>
    <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] > '0'): ?>
        <input type="hidden" name="radioShoninUser" value="<?= h($requestData['radioShoninUser']) ?>"/>
        <?php if (array_key_exists('shoninUserLabel', $requestData)): ?>
            <input type="hidden" name="shoninUserLabel" value="<?= h($requestData['shoninUserLabel']) ?>"/>
        <?php endif; ?>
    <?php endif; ?>
    <input type="hidden" name="kigyoName" value="<?= h($requestData['kigyoName']) ?>"/>
    <input type="hidden" name="shiiresakiName" value="<?= h($requestData['shiiresakiName']) ?>"/>
    <input type="hidden" name="daibunruiName" value="<?= h($requestData['daibunruiName']) ?>"/>
    <?php if (array_key_exists('chubunruiName', $requestData)): ?>
        <input type="hidden" name="chubunruiName" value="<?= h($requestData['chubunruiName']) ?>"/>
    <?php endif; ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeFrom', ['val' => h($requestData['shokuzaiCodeFrom'])]); ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeTo', ['val' => h($requestData['shokuzaiCodeTo'])]); ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeList', ['val' => h($requestData['shokuzaiCodeList'])]); ?>
    <?= $this->AspitFood->hidden('shokuzaiCodeMethod', ['val' => h($requestData['shokuzaiCodeMethod'])]); ?>
    <input type="hidden" name="shokuzaiName" value="<?= h($requestData['shokuzaiName']) ?>"/>
    <input type="hidden" name="shokuzaiNameCondition" value="<?= h($requestData['shokuzaiNameCondition']) ?>"/>
    <input type="hidden" name="dateBaseDateFrom" value="<?= h($requestData['dateBaseDateFrom']) ?>"/>
    <input type="hidden" name="dateBaseDateTo" value="<?= h($requestData['dateBaseDateTo']) ?>"/>
    <input type="hidden" name="sequence" value="<?= h($requestData['sequence']) ?>"/>
    <input type="hidden" name="sequenceHistory" value="<?= h($requestData['sequenceHistory']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($requestData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('shoriMode', ['val' => h($requestData['shoriMode'])]); ?>
    <?= $this->AspitFood->hidden('checkMode', ['val' => $isCheckMode ? 1 : 0]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_', 'ページ内'); ?>
    </div>

    <div class="divSearchFrame">
        <label class="cell_field shokuzai-cell-normal"></label><span class="cell_span">：&nbsp;&nbsp; 未承認</span>
        <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
            <label class="cell_field shokuzai-cell-approved-1st"></label><span
                class="cell_span">：&nbsp;&nbsp; 一次承認済</span>
        <?php endif; ?>
        <label class="cell_field shokuzai-cell-available"></label><span class="cell_span">：&nbsp;&nbsp; 使用可能食材</span>
        <label class="cell_field shokuzai-cell-prohibited"></label><span class="cell_span">：&nbsp;&nbsp; 使用不可食材</span>
        <?php if ($kigyoMasterSetting['食材承認ルート設定使用段階'] === '2'): ?>
            <label class="cell_field shokuzai-cell-remanded"></label><span class="cell_span">：&nbsp;&nbsp; 差し戻し</span>
        <?php endif; ?>
        <label class="cell_field shokuzai-cell-rejected"></label><span class="cell_span">：&nbsp;&nbsp; 却下</span>
        <label class="cell_field shokuzai-cell-processing"></label><span class="cell_span">：&nbsp;&nbsp; 承認処理中</span>
    </div>

    <?= $this->AspitFood->hidden('existCheck', ['val' => h($existCheck)]); ?>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
