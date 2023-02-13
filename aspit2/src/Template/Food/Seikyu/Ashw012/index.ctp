<script>
  editData = <?= json_encode($objPagingData->data) ?>;
</script>
<?php
  //画面毎のcss、jsはここで指定
  $this->append('localCss', $this->Html->css('food/seikyu/ashw012.css',['timestamp' => 'force']));
  $this->append('localScripts', $this->Html->script('food/seikyu/ashw012.js',['timestamp' => 'force']));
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
          <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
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
                <dd class="item1 flex">
                  <div class="cp_ipselect cp_sl02 w10">
                    <?php if($objPagingData->limitList): ?>
                      <?= $this->AspitSeikyu->viewListLine('sel_DispNum', 'sel_DispNum', 'js-select', $arrSearchParams['sel_DispNum']) ?>
                    <?php endif; ?>
                  </div>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_DispNum'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_DispNum']) ?></span>
                  <?php endif; ?>
                </dd>
                <dt>
                  締年月
                  <span class="must"></span>
                </dt>
                <dd class="item1">
                  <?= $this->Form->control('txt_ShimeTsuki', [
                    'type' => 'text',
                    'id' => 'txt_ShimeTsuki',
                    'class' => 'txt w10 txt_calendar_ym',
                    'label' => false,
                    'value' => (empty($arrSearchParams['txt_ShimeTsuki'])? '': $arrSearchParams['txt_ShimeTsuki']),
                    'maxlength' => 7,
                  ]) ?>
                  <?php if(!empty($arrErrorList['fields']['search']['txt_ShimeTsuki'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_ShimeTsuki']) ?></span>
                  <?php endif; ?>
                </dd>
            <dt>
              登録日
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_TourokuDateSt', [
                'type' => 'text',
                'id' => 'txt_TourokuDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_TourokuDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_TourokuDateEd', [
                'type' => 'text',
                'id' => 'txt_TourokuDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_TourokuDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_TourokuDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_TourokuDateSt']) ?></span>
              <?php endif; ?>
            </dd>
                <dt>
                  受取側
                </dt>
                <dd class="item1 selbox_relative">
                  <div class="w91">
                    <?php /* ラップするDIVでselect_labelが並ばない
                    <?= $this->Form->control('sel_HakkoSaki', [
                      'type' => 'select',
                      'id' => 'sel_HakkoSaki',
                      'class' => 'js_hakkosaki',
                      'label' => false,
                      'options' => $arrHakkousakiList,
                      'value' => $arrSearchParams['sel_HakkoSaki'],
                      'empty' => '　',
                    ]);
                    ?>
                    */ ?>
                    <select id="sel_HakkoSaki" name="sel_HakkoSaki" class='js_hakkosaki'>
                      <option value='0' data-name=''>&nbsp;</option>
                      <?php foreach($arrHakkousakiList as $key => $item): ?>
                      <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_HakkoSaki']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <span class='select_label'></span>
                    <?php if(!empty($arrErrorList['fields']['search']['sel_HakkoSaki'])): ?>
                    <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_HakkoSaki']) ?></span>
                    <?php endif; ?>
                  </div>
                </dd>
                <dt>
                  締状況
                </dt>
                <dd class="item1 flex">
                  <div class="cp_ipselect cp_sl02 w10">
                    <?= $this->Form->control('sel_ShimeSt', [
                      'type' => 'select',
                      'id' => 'sel_ShimeSt',
                      'class' => 'js-select',
                      'label' => false,
                      'options' => $arrShimeStList,
                      'value' => $arrSearchParams['sel_ShimeSt'],
                    ]);
                    ?>
                    <?php if(!empty($arrErrorList['fields']['search']['sel_ShimeSt'])): ?>
                    <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_ShimeSt']) ?></span>
                    <?php endif; ?>
                  </div>
                </dd>
                <dt>
                  取込ステータス
                </dt>
                <dd class="item1 flex">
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
                    <?php if(!empty($arrErrorList['fields']['search']['sel_ShimeSt'])): ?>
                    <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_ShimeSt']) ?></span>
                    <?php endif; ?>
                  </div>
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
            <input type="hidden" name="dlfHS1" id="dlfHS1">
            <input type="hidden" name="dlfSDT" id="dlfSDT">
          <?= $this->AspitFood->formEnd(); ?>
          <div class="nop">&nbsp;</div>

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
                  <col class='w10'><!-- 締年月 -->
                  <col class='w15'><!-- 受取側 -->
                  <col class='w5'><!-- 締状況 -->
                  <col class='w15'><!-- 取込開始日時 -->
                  <col class='w15'><!-- 請求データ反映日時 -->
                  <col class='w10'><!-- 取込ステータス -->
                  <col class='w30'><!-- エラーファイル -->
                </colgroup>
                <thead>
                  <tr>
                    <th>締年月</th>
                    <th>受取側</th>
                    <th>締状況</th>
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
                      <td><?= h($row['締年月']) ?></td>
                      <td><?= h($row['発行先名']) ?></td>
                      <td><?= h($row['締状況']) ?></td>
                      <td><?= h($row['取込開始日時']) ?></td>
                      <td><?php if($row['取込ｽﾃｰﾀｽ'] == '取込完了') echo h($row['請求ﾃﾞｰﾀ反映日時']) ?></td>
                      <td><?= h($row['取込ｽﾃｰﾀｽ']) ?></td>
                      <td><?php
                        //取込ステータスが「99」（取込エラー）で、「ｴﾗｰﾌｧｲﾙﾊﾟｽ」「ｴﾗｰﾌｧｲﾙ名」があり、ダウンロード権限があれば、ｴﾗｰﾌｧｲﾙダウンロードリンクを表示する
                        if($row['取込ｽﾃｰﾀｽ'] == '取込エラー' && !empty($row['ｴﾗｰﾌｧｲﾙﾊﾟｽ']) && !empty($row['ｴﾗｰﾌｧｲﾙ名']) && $this->AspitSeikyu->chkFncAuth($programId, "dl")):
                          echo $this->Html->link(
                            h("ERR " . $row['ｴﾗｰﾌｧｲﾙ名']),
                            "javascript:errorFileDl('{$row['dlfHS1']}', '{$row['dlfSDT']}');",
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