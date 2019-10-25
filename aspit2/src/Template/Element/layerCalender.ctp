<?php /* このファイルはaspit_food.ctp用のカレンダー部品です。 */ ?>
<div class="calendar-header flexbox-space-between">
    <div id="layerCalender_labelCalendarTitle" class="base-color"></div>
    <div id="layerCalender_actionClose">×</div>
</div>

<table class="calendar-paginator">
    <tr>
        <td></td>
        <td id="layerCalender_actionCalendarPrevYear"></td>
        <td id="layerCalender_labelCalendarYear" class="calendar-label"></td>
        <td id="layerCalender_actionCalendarNextYear"></td>
        <td></td>
        <td id="layerCalender_actionCalendarPrevMonth"></td>
        <td id="layerCalender_labelCalendarMonth" class="calendar-label"></td>
        <td id="layerCalender_actionCalendarNextMonth"></td>
        <td></td>
    </tr>
</table>

<table class="calendar-main">
    <thead>
    <tr>
        <td class="calendar-weekday-0">日</td>
        <td class="calendar-weekday-1">月</td>
        <td class="calendar-weekday-2">火</td>
        <td class="calendar-weekday-3">水</td>
        <td class="calendar-weekday-4">木</td>
        <td class="calendar-weekday-5">金</td>
        <td class="calendar-weekday-6">土</td>
    </tr>
    </thead>
    <tbody>
    <?php for ($row = 0; $row < 6; $row++) : ?>
        <tr id="layerCalender_row_<?= $row ?>">
            <?php for ($col = 0; $col < 7; $col++) : ?>
                <td id="layerCalender_day_<?= $row ?>_<?= $col ?>">
                    <div class="calendar-text"></div>
                    <input type="hidden" class="calendar-date" value="">
                </td>
            <?php endfor; ?>
        </tr>
    <?php endfor; ?>
    </tbody>
</table>

<div class="calendar-footer flexbox-flex-end">
    <div id="layerCalender_actionReset">リセット</div>
</div>
