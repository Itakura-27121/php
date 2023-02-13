<script>
  editData = <?= json_encode($objPagingData->data) ?>;
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/ashw014.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw014.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
      <div class="contents">
        <div class="contents_inner">
          <?php //相関エラー表示 ?>
          <?php if(!empty($arrErrorList['area'])): ?>
          <div class='error_area'>
            <ul>
              <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
            </ul>
          </div>
          <?php endif; ?>
          <?php ///相関エラー表示 ?>
          <?= $this->AspitFood->formCreate('handover_form', ['type' => 'post', 'id' => 'handover_form', 'class' => 'handover_form']); ?>
            <?php foreach($arrHandoverListSearchParams as $strKey => $strValue): ?>
              <?= $this->AspitFood->hidden($strKey, ['val' => $strValue]); ?>
            <?php endforeach ?>
          <?= $this->AspitFood->formEnd(); ?>
          <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
            <input type='hidden' name='form_type' id='form_type' value='ashw014'>
            <input type="hidden" name="now_page" id="now_page" value="<?= h($objPagingData->page) ?>">
            <?php //検索結果があれば検索フォームをたたむ ?>
            <?php if($arrSearchParams['bol_searched']): ?>
            <div class='search_conditions_area' style="display: none;">
            <?php else: ?>
            <div class='search_conditions_area'>
            <?php endif; ?>
              <dl class="table_input">
                <dt>
                  表示件数
                </dt>
                <dd class="item1 flex" style="flex-direction: column;">
                  <div class="cp_ipselect cp_sl02 w10">
                    <?php if($objPagingData->limitList): ?>
                      <?= $this->AspitSeikyu->viewListLine('sel_DispNum', 'sel_DispNum', 'js-select', $arrSearchParams['sel_DispNum']) ?>
                    <?php endif; ?>
                  </div>
                  <div><?= $this->AspitSeikyu->fieldsError('search/sel_DispNum') ?></div>
                </dd>
                <dt>
                  請求書式
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
                </dt>
                <dd class="item1 selbox_relative">
                  <div class="w91">
                    <?php /* ラップするDIVでselect_labelが並ばない
                    <?= $this->Form->control('sel_Seikyushoshiki', [
                      'type' => 'select',
                      'id' => 'sel_Seikyushoshiki',
                      'class' => 'js_hakkosaki',
                      'label' => false,
                      'options' => $arrSeikyushosikimeiList,
                      'value' => $arrSearchParams['sel_Seikyushoshiki'],
                      'empty' => '　',
                    ]);
                    ?>
                    */ ?>
                    <select id="sel_Seikyushoshiki" name="sel_Seikyushoshiki" class='js_hakkosaki'>
                      <option value='0' data-name=''>&nbsp;</option>
                      <?php foreach($arrSeikyushosikimeiList as $key => $item): ?>
                      <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Seikyushoshiki']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <span class='select_label'></span>
                    <?= $this->AspitSeikyu->fieldsError('search/sel_Seikyushoshiki') ?>
                  </div>
                </dd>
                <dt>
                  取込ステータス
                </dt>
                <dd class="item1 flex" style="flex-direction: column;">
                  <div class="cp_ipselect cp_sl02 w10">
                    <?= $this->Form->control('sel_InportSt', [
                      'type' => 'select',
                      'id' => 'sel_InportSt',
                      'class' => 'js-select',
                      'label' => false,
                      'options' => $arrInportStList,
                      'value' => $arrSearchParams['sel_InportSt'],
                    ]);
                    ?>
                  </div>
                  <div><?= $this->AspitSeikyu->fieldsError('search/sel_InportSt') ?></div>
                </dd>
                <dt>
                  エラー確認状況
                </dt>
                <dd class="item1 flex" style="flex-direction: column;">
                  <div class="cp_ipselect cp_sl02 w10">
                    <?= $this->Form->control('sel_ErrorCheckFlgSt', [
                      'type' => 'select',
                      'id' => 'sel_ErrorCheckFlgSt',
                      'class' => 'js-select',
                      'label' => false,
                      'options' => $arrErrorCheckFlgList,
                      'value' => $arrSearchParams['sel_ErrorCheckFlgSt'],
                    ]);
                    ?>
                  </div>
                  <div><?= $this->AspitSeikyu->fieldsError('search/sel_ErrorCheckFlgSt') ?></div>
                </dd>
              </dl>
            </div>
            <div class="search_btn_area">
              <a href="javascript:searchFormSubmit();" class="btn btn_green btn_search">検索</a>
              <?php //リクエスト結果を表示時は検索フォームをたたむ ?>
              <?php if($arrSearchParams['bol_searched']): ?>
              <a href="javascript:void(0);" class="lnk lnk_search_conditions close no_loading">▼詳細条件を表示する</a>
              <?php else: ?>
              <a href="javascript:void(0);" class="lnk lnk_search_conditions open no_loading">▲詳細条件を非表示にする</a>
              <?php endif ?>
            </div>
          <?= $this->AspitFood->formEnd(); ?>
          <?= $this->AspitFood->formCreate('dl_form', ['type' => 'post', 'id' => 'dl_form', 'class' => 'dl_form']); ?>
            <input type="hidden" name="dlfUID" id="dlfUID">
            <input type="hidden" name="dlfSDT" id="dlfSDT">
          <?= $this->AspitFood->formEnd(); ?>
          <div class="nop">
            <a href="javascript:void(0);" id="seikyu_torikomi" class="btn_green">請求取込</a>
          </div>

          <?php //リクエストがあったら表示 ?>
          <?php if($arrSearchParams['bol_searched']): ?>
            <?php //検索結果が無い場合は、表示部中央赤文字「検索データはありませんでした。」を表示 ?>
            <?php if(!count($objPagingData->data)): ?>
            <div class="nodata">検索データはありませんでした。</div>
            <?php else: ?>
            <?= $this->AspitSeikyu->viewPageIndex() ?>
            <div class='list_area'>
              <table>
                <colgroup>
                  <col class='w10'><!-- 請求書式 -->
                  <col class='w15'><!-- 取込ファイル名 -->
                  <col class='w15'><!-- 取込開始日時 -->
                  <col class='w15'><!-- 請求データ反映日時 -->
                  <col class='w10'><!-- 取込ステータス -->
                  <col class='w30'><!-- エラーファイル -->
                </colgroup>
                <thead>
                  <tr>
                    <th>請求書式</th>
                    <th>取込ファイル名</th>
                    <th>取込開始日時</th>
                    <th>請求データ反映日時</th>
                    <th>取込ステータス</th>
                    <th>エラーファイル</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $cnt = 0; ?>
                  <?php foreach ($objPagingData->data as $idx => $row): ?>
                    <tr class="<?= (($idx + 1) % 2 === 0) ? 'even' : 'odd' ?>">
                      <td><?= h($row['請求書書式名']) ?></td>
                      <td><?= h($row['取込ﾌｧｲﾙ名']) ?></td>
                      <td><?= h($row['取込開始日時']) ?></td>
                      <td><?php if($row['取込ｽﾃｰﾀｽ'] == '取込完了'): ?><?= h($row['請求ﾃﾞｰﾀ反映日時']) ?><?php endif; ?></td>
                      <td><?= h($row['取込ｽﾃｰﾀｽ']) ?></td>
                      <td><?php
                        //取込ステータスが「取込エラー」で、「ｴﾗｰﾌｧｲﾙﾊﾟｽ」「ｴﾗｰﾌｧｲﾙ名」があり、ダウンロード権限があれば、ｴﾗｰﾌｧｲﾙダウンロードリンクを表示する
                        if($row['取込ｽﾃｰﾀｽ'] == '取込エラー' && !empty($row['ｴﾗｰﾌｧｲﾙﾊﾟｽ']) && !empty($row['ｴﾗｰﾌｧｲﾙ名']) && $this->AspitSeikyu->chkFncAuth($programId, "dl")):
                          echo $this->Html->link(
                            h("ERR " . $row['ｴﾗｰﾌｧｲﾙ名']),
                            "javascript:errorFileDl('{$row['dlfUID']}', '{$row['dlfSDT']}');",
                            ['class' => 'link_underline no_loading']
                          );
                        endif;
                      ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
  </div>
</div>