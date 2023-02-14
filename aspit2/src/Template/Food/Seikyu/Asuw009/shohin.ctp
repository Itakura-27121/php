<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  strTitleName = "<?= $strTitleName ?>";
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/asuw009.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw009.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div style="display: flex; justify-content: space-between;">
      <div style="display: flex;">
        <label class="tab_item" onclick="move('omote');">請求書おもて</label>
        <label class="tab_item" onclick="move('tenpo');">店舗・部門明細</label>
        <label class="tab_item active" >商品明細</label>
        <label class="tab_item" onclick="move('rireki');">改訂履歴</label>
      </div>
      <div style="display: flex; gap: 30px;">
        <?php if(!$arrShohinData['削除ﾌﾗｸﾞ']): ?>
        <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>
        <?php endif ?>
        <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
      </div>
    </div>
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
          <ul>
            <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
          </ul>
        </div>
        <?php elseif(!empty($arrSuccessList)): ?>
          <div class='success_area'>
            <ul>
              <li><?= implode('</li><li>', $arrSuccessList) ?></li>
            </ul>
          </div>
        <?php endif; ?>
        <?php ///相関エラー表示 ?>

        <dl class="table_input" style="width: 50%;">
          <dt>
            発行側　階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
          </dt>
          <dd class="item1 flex">
            <label for="hakko_kaisou1">
              <input type="text" name="hakko_kaisou1" class="txt w100 disabled" value="<?= h($arrShohinData['発行側　階層１CD']) ?>　<?= h($arrShohinData['発行側　階層１名称']) ?>" readonly>
            </label>
          </dd>
          <dt>
            発行側　階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?>
          </dt>
          <dd class="item1 flex">
            <label for="hakko_kaisou2" class="w100">
              <input type="text" name="hakko_kaisou2" class="txt w100 disabled" value="<?= ($arrShohinData['発行側　階層２CD'] !== "0") ? h($arrShohinData['発行側　階層２CD'] . " " . $arrShohinData['発行側　階層２名称']): "" ?>" readonly>
            </label>
          </dd>
          <dt>
            階層１
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou1" class="w100">
              <input type="text" name="kaisou1" class="txt w100 disabled" value="<?= h($arrShohinData['階層１CD'] . " " . $arrShohinData['階層１名称']) ?>" readonly>
            </label>
          </dd>
          <dt>
            階層２
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "4") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou2" class="w100">
              <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrShohinData['階層２CD'] !== "0") ? h($arrShohinData['階層２CD'] . " " . $arrShohinData['階層２名称']): "" ?>" readonly>
            </label>
          </dd>
          <dt>
            階層３
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "5") ?>
          </dt>
          <dd class="item1 flex">
            <label for="kaisou3" class="w100">
              <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrShohinData['階層３CD'] !== "0") ? h($arrShohinData['階層３CD'] . " " . $arrShohinData['階層３名称']): "" ?>" readonly>
            </label>
          </dd>
        </dl>
        <dl class="table_input table_margin" style="width: 50%;">
          <dt>
            請求書番号
          </dt>
          <dd class="item1 flex">
            <label for="seikyuNo" class="w30">
              <input type="text" name="seikyuNo" class="txt w100 disabled" value="<?= h($arrShohinData['請求書番号']) ?>" readonly>
            </label>
            <label for="kaiteiNo" class="w10">
              <input type="text" name="kaiteiNo" class="txt w100 disabled txt_center" value="<?= h($arrShohinData['改訂番号']) ?>" readonly>
            </label>
          </dd>
          <dt>
            公開日時
          </dt>
          <dd class="item1 flex">
            <label for="koukaiDate" class="w40">
              <input type="text" name="koukaiDate" class="txt w100 disabled" value="<?= h($arrShohinData['公開日時']) ?>" readonly>
            </label>
          </dd>
          <dt>
            書式
            <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "6") ?>
          </dt>
          <dd class="item1 flex">
            <label for="shoshiki" class="w80">
              <input type="text" name="shoshiki" class="txt w100 disabled" value="<?= h($arrShohinData['書式']) ?>" readonly>
            </label>
          </dd>
        </dl>

        <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
          <?php foreach($arrPostParams as $strKey => $strValue): ?>
          <input type='hidden' name='<?= h($strKey) ?>' id='<?= h($strKey) ?>' value='<?= h($strValue) ?>'>
          <?php endforeach ?>
          <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
            <?php if (is_array($key[2]) === true) : ?>
              <?php foreach($key[2] as $strVal): ?>
                <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
              <?php endforeach ?>
            <?php else : ?>
              <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
            <?php endif ?>
          <?php endforeach ?>
          <input type='hidden' name='hid_tenpu_download_uuid' id='hid_tenpu_download_uuid' value=''>
        <?= $this->AspitFood->formEnd(); ?>
        <?= $this->AspitFood->formCreate(NULL, [
          'id'  => 'gotoAsuw008Form', 'type' => 'post', 'target' => '',
          'url' => $this->Url->build(['controller' => 'asuw008', 'prefix' => 'food/seikyu', '_base' =>false])
        ]); ?>
        <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
        <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
          <?php if (is_array($key[2]) === true) : ?>
            <?php foreach($key[2] as $strVal): ?>
              <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
            <?php endforeach ?>
          <?php else : ?>
            <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
          <?php endif ?>
        <?php endforeach ?>
        <?= $this->AspitFood->formEnd(); ?>

        <?php if($objHelperPagingData->data): ?>
        <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_asuw009', '行数') ?>
        <div class='list_area'>
          <table id="shohin_table">
            <colgroup>
              <col class='w5'><!--  -->
              <col class='w10'><!-- 商品コード1 -->
              <col class='w30'><!-- 商品名/備考 -->
              <col class='w7'><!-- 税率 -->
              <col class='w8'><!-- 数量 -->
              <col class='w8'><!-- 単位 -->
              <col class='w8'><!-- 入数 -->
              <col class='w8'><!-- 単価 -->
              <col class='w8'><!-- 金額(税抜) -->
              <col class='w8'><!-- 消費税額 -->
            </colgroup>
            <thead>
              <tr>
                <th colspan="10" class="txt_left">店舗/部門/取引日/伝票番号/備考</th>
              </tr>
              <tr>
                <th></th>
                <th>商品コード</th>
                <th>商品名/備考</th>
                <th>税率</th>
                <th>数量</th>
                <th>単位</th>
                <th>入数</th>
                <th>単価</th>
                <th>金額(税抜)</th>
                <th>消費税額</th>
              </tr>
            </thead>
            <tbody class="odd">
            <?php $rowCount = 1; ?>
            <?php foreach ($objHelperPagingData->data as $row): ?>
              <?php if ($row['ﾚｺｰﾄﾞ区分'] === "1" || $row['ﾚｺｰﾄﾞ区分'] === "2" || $row['ﾚｺｰﾄﾞ区分'] === "3"): ?>
              <tr class='table_tr'>
                <td colspan="10">
                  <?= h($row['伝票-階層CD']) ?> <?= h($row['伝票-階層名称']) ?>
                </td>
              </tr>
              <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "4"): ?>
              <tr class='table_tr'>
                <td></td>
                <td colspan="2">
                  伝票日付：<?= h($row['伝票-伝票日付']) ?> 伝票番号：<?= h($row['伝票-伝票番号']) ?>
                </td>
                <td colspan="5" class="txt_right">
                  <?= h($row['伝票-タイトル']) ?>
                </td>
                <td class="txt_right">
                  <?= h(number_format($row['伝票-伝票合計金額'])) ?>
                </td>
                <td></td>
              </tr>
              <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "5"): ?>
              <tr class='table_tr'>
                <td></td>
                <td  colspan="9">
                  伝票備考：<?= h($row['伝票-備考']) ?>
                </td>
              </tr>
              <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "6"): ?>
              <tr class='table_tr'>
                <td>
                </td>
                <td>
                  <?= h($row['明細-商品コード']) ?>
                </td>
                <td>
                  <?= h($row['明細-商品名']) ?>
                </td>
                <td class="txt_center">
                  <?= h($row['明細-税率']) ?>
                </td>
                <td class="txt_right">
                  <?= h(number_format($row['明細-数量'],3)) ?>
                </td>
                <td>
                  <?= h($row['明細-単位']) ?>
                </td>
                <td class="txt_right">
                  <?= h(number_format($row['明細-入数'],3)) ?>
                </td>
                <td class="txt_right">
                  <?= h(number_format($row['明細-単価'],2)) ?>
                </td>
                <td class="txt_right">
                  <?= h(number_format($row['明細-金額（税抜）'])) ?>
                </td>
                <td></td>
              </tr>
              <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "7"): ?>
              <tr class='table_tr'>
                <td></td>
                <td  colspan="9">
                  明細備考：<?= h($row['明細-備考']) ?>
                </td>
              </tr>
              <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "9"): ?>
              <tr class='table_tr'>
                <td></td>
                <td id="title_<?= $rowCount ?>" class="txt_right" colspan="6">
                  <?= h($row['合計-タイトル']) ?>
                </td>
                <td class="txt_center">
                  <?= h($row['合計-税率']) ?>
                </td>
                <td class="txt_right">
                  <?= h(number_format($row['合計-金額（税抜）'])) ?>
                </td>
                <?php if($arrShohinData['消費税計算単位'] === "伝票単位"): ?>
                <td class="txt_right">
                  <?= h(number_format($row['合計-消費税額'])) ?>
                </td>
                <?php else: ?>
                <td></td>
                <?php endif; ?>
              </tr>
              <?php endif; ?>
              <?php $rowCount++; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="nodata">データはありません。</div>
        <?php endif; ?>
        <div class='btn_area' id="btn_area_commit">
          <ul>
            <li>
              <a href="javascript:void(0);" id="btn_Shime" name="sel_Shime" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>
            </li>
          </ul>
        </div>
        <div id="overlay" class="overlay"></div>
        <div class="modal_window_pdf">
          <div class="pdf_preview_div" id="pdf_preview_div"></div>
          <div style="display: flex; justify-content: center; gap: 100px;">
            <dl id="tenpu_file_hakko">
              <dt class="font_bold" style="margin-top: 10px;">添付ファイル（発行側）</dt>
              <?php if(!empty($arrShohinData['添付ﾌｧｲﾙUUID1'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrShohinData['添付資料（発行側）－添付資料１名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['添付ﾌｧｲﾙUUID2'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrShohinData['添付資料（発行側）－添付資料２名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['添付ﾌｧｲﾙUUID3'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrShohinData['添付資料（発行側）－添付資料３名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['添付ﾌｧｲﾙUUID4'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrShohinData['添付資料（発行側）－添付資料４名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['添付ﾌｧｲﾙUUID5'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrShohinData['添付資料（発行側）－添付資料５名称'] ?></a></dd>
              <?php endif ?>
            </dl>
            <dl id="tenpu_file_uketori">
              <dt class="font_bold" style="margin-top: 10px;">添付ファイル（受取側）</dt>
              <?php if(!empty($arrShohinData['受取先添付ﾌｧｲﾙUUID1'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['受取先添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrShohinData['添付資料１名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['受取先添付ﾌｧｲﾙUUID2'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['受取先添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrShohinData['添付資料２名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['受取先添付ﾌｧｲﾙUUID3'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['受取先添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrShohinData['添付資料３名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['受取先添付ﾌｧｲﾙUUID4'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['受取先添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrShohinData['添付資料４名称'] ?></a></dd>
              <?php endif ?>
              <?php if(!empty($arrShohinData['受取先添付ﾌｧｲﾙUUID5'])): ?>
                <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrShohinData['受取先添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrShohinData['添付資料５名称'] ?></a></dd>
              <?php endif ?>
            </dl>
          </div>
          <div class="modal_btn">
            <a href="javascript:previewPdfClose();" class="btn btn_close no_loading">閉じる</a>
          </div>
        </div>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
