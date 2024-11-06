<?php
/**
 * Aspit
 */
declare(strict_types=1);

(function () {
    $revisionList = [
        'Food/aspit_Food.css'              => '24.11.1',
        'Food/aspit_Food_tablet.css'       => '24.7.23', //形式上用意してあるが、aspit_Food_tablet.cssの更新時はaspit_Food.cssのリビジョンを更新する事
        'Food/aspit_Food_Smartphone.css'   => '24.7.23', //形式上用意してあるが、aspit_Food_Smartphone.cssの更新時はaspit_Food.cssのリビジョンを更新する事
        'Food/Fcseikyu.css'                => '23.4.25',
        'Food/Hacchu.css'                  => '19.6.24',
        'Food/Juchu.css'                   => '19.6.24',
        'Food/Kintai.css'                  => '19.12.9',
        'Food/Koguchi.css'                 => '19.6.24',
        'Food/Master.css'                  => '19.6.24',
        'Food/Other.css'                   => '23.10.2',
        'Food/Safety.css'                  => '23.12.26',
        'Food/Seikyu.css'                  => '19.6.24',
        'Food/Seisankanri.css'             => '19.6.24',
        'Food/Transfer.css'                => '19.6.24',
        'Food/Uriage.css'                  => '19.6.24',
        'Food/Zaiko.css'                   => '19.6.24',
        'Food/Api/tenpoPassAuthorized.css' => '19.3.7',
    ];
    $GLOBALS['aspit_Revision_css_food'] = $revisionList;
})();
