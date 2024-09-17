<?php
return [
    /**
     * Aspitの環境設定
     *
     * @version  Rev 17.11.22 No.17_034 PHP共通処理 by 吉村
     * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 by 吉村
     * @version  Rev 22.6.7   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
     * @version  Rev 22.6.9   V2A9-387 ローカルタイムレコーダー機能における勤務一覧画面の表示方式変更 by 吉村
     * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） 請求用接続を追加 by 吉村
     * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 制限ログオンキーのリストに'termOfServiceId'を追加 by 吉村
     * @version  Rev 23.9.20  V2A9-397 ASPITシステム　次期システムへの移行（s-1177） サーバー移行(2012→2019)に伴う改修 by 川上
     * @version  Rev 23.11.14 V2A9-98 食の安心情報サービス　リニューアル（s-1162）「Aspit.path.batch.fdb」を追加 by 吉村
     * @version  Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し by 松本
     * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
     * @version  Rev 24.9.13  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1053） by 吉村
     */
    'Aspit' => [
        /**
         * デバッグレベルの上書き用設定:
         *
         * 1 や trueを指定すると、app.phpの'debug'設定を上書きしてデバッグモードとして動作する。
         * 本番環境では、0 や false を指定すること。
         */
        'debug'     => true,

        /**
         * https接続とするポート番号の配列:
         *
         * このポート番号でアクセスされた場合、AspitIDのCookieのsecure属性を設定する。
         * https接続となるテスト環境・本番環境では[8080]、のように設定すること。
         */
        'https'     => [],

        /**
         * サーバの表示名:
         *
         * CakePHPの死活確認用画面（AliveCake）のためのサーバ表示名。
         * 本番環境では '１号機'、'２号機' のように設定すること。
         */
        'aliveName' => 'ｎ号機',

        /**
         * Aspitファイルログの出力設定:
         *
         * - level ： 出力ログレベル（デフォルト値）
         *            'info' : 本番環境向け。'error'と'info'を出力（規定値）。
         *            'debug': 開発環境向け。'info'に、デバッグ情報の'debug'を追加する。下記のSQL出力内容の詳細デバッグログを除く。
         *            'trace': ローカル開発環境向け。'debug'に、SQL出力内容の詳細デバッグログの'debug'を追加する。
         * - (プログラムID) ： プログラムID別の出力ログレベル設定が可能。
         */
        'log'       => [
            'level'       => 'trace',
            'logon'       => [
                'level' => 'info',
            ],
            'auth'        => [
                'level' => 'info',
            ],
            'top'         => [
                'level' => 'info',
            ],
            'header'      => [
                'level' => 'info',
            ],
            'tjf370'      => [
                'level' => 'info',
            ],
            'selectbox'   => [
                'level' => 'info',
            ],
            'searchlayer' => [
                'level' => 'info',
            ],
        ],

        /**
         * パス設定:
         */
        'path'      => [
            /**
             * ベースフォルダ設定:
             *
             * - 'asp' => 'aspit',  //ASP用
             * - 'php' => 'aspit2', //PHP用
             */
            'base'        => [
                'asp' => 'aspit',
                'php' => 'aspit2',
            ],

            /**
             * ログ出力先パス:
             *
             * - fileLog     => ファイルログ出力先パス
             * - action      => アクションログ出力先パス
             * - operation   => オペレーションログ出力先パス
             * - accessAdmin => アクセスログ(管理者)出力先パス
             * - accessUser  => アクセスログ(ユーザ)出力先パス
             *
             * ※行末の「\」は厳禁
             */
            'log'         => [
                'fileLog'     => 'D:\aspit\log',
                'action'      => 'D:\aspit\actionlog',
                'operation'   => '\\\\aspitfsdev2019\\operationlog_kaihatsu',
                'accessAdmin' => '\\\\aspitfsdev2019\\accesslog_Kaihatsu\\Admin',
                'accessUser'  => '\\\\aspitfsdev2019\\accesslog_Kaihatsu\\User',
            ],

            /**
             * 帳票PDF出力先（temprdf）のパス:
             *
             * - 'local'      => 'd:\aspit\food\rdf',                                 //ＡＰサーバ上の帳票フォルダ
             * - 'fileServer' => '\\\\aspitfsdev2019\AspFileBackup_Kaihatsu\temprdf', //ファイルサーバ上の帳票フォルダ
             *
             * ※行末の「\」は厳禁
             */
            'pdf'         => [
                'local'      => 'd:\aspit\food\rdf',
                'fileServer' => '\\\\aspitfsdev2019\AspFileBackup_Kaihatsu\temprdf',
            ],

            /**
             * アップロードファイル配置先のパス:
             *
             * - 'fileServer' => '\\\\aspitfsdev2019\AspFileBackup_Kaihatsu', //ファイルサーバ上のアップロードファイル配置フォルダ
             * ※ローカルのファイル配置先は「php.ini の upload_tmp_dir」
             *
             * ※行末の「\」は厳禁
             */
            'upload'      => [
                'fileServer' => '\\\\aspitfsdev2019\AspFileBackup_Kaihatsu',
            ],

            /**
             * バッチEXE配置フォルダのパス:
             *
             * ※行末の「\」は厳禁
             */
            'batch'       => [
                'dotNet' => 'C:\SRC\BATCH',
                'seikyu' => 'C:\SRC\BATCH_SEIKYU',
                'fdb'    => 'C:\SRC\FDB\BatchFdb',
                'old'    => 'C:\SRC',
            ],

            /**
             * BatchFcm用のバッチファイルのパス:
             */
            'batchFcmBat' => 'C:\SRC\BatchFcm\bin\BatchFcm.bat',

            /**
             * 帳票出力用のバッチファイルのパス(旧):
             */
            'svfBat'      => 'C:\SRC\SVF\svf.bat',

            /**
             * 帳票出力用のバッチファイルのパス:
             * - 'Standard' => 'C:\SRC\SVF\svf.bat',       //通常接続
             * - 'Extend'   => 'C:\SRC\SVF2nd\svf.bat',    //国分機能用接続
             * - 'Kintai'   => 'C:\SRC\SVFKintai\svf.bat', //勤怠用接続
             * - 'Seikyu'   => 'C:\SRC\SVFSeikyu\svf.bat', //請求用接続
             */
            'svfBatPath'  => [
                'Standard' => 'C:\SRC\SVF\svf.bat',
                'Extend'   => 'C:\SRC\SVF2nd\svf.bat',
                'Kintai'   => 'C:\SRC\SVFKintai\svf.bat',
                'Seikyu'   => 'C:\SRC\SVFSeikyu\svf.bat',
            ],
        ],

        /**
         * URL設定:
         */
        'url'       => [
            /**
             * ログオン画面の戻るボタン押下時のリダイレクト先:
             */
            'home'      => 'https://aspit.jp/',

            /**
             * 専用URLログオンチェックリスト:
             *
             * キー：env('HTTP_HOST')
             * 値：[M_ユーザ].[urlcheck]の値
             */
            'checkList' => [
                'mitsubishi.f-aspit.com' => 'mitsubishi.f-aspit.com',
            ],


            /**
             * ポート番号とＵＲＬ（プロトコル＋ホスト名＋ドメイン名）のマッピング
             *
             * ※注：この項目だけは、aspit-environment-default.php での中身を空にしておくこと。
             * aspit-environment.php にて値を以下のように入れること。
             * 例:
             * 'portMap'   => [
             *     80   => 'http://aspitapdev2008',
             *     8001 => 'http://192.168.83.173:8001'
             * ],
             */
            'portMap'   => [
            ],

            'sub' => [
                /**
                 * ログオン後リダイレクト先のURL:
                 *
                 * - 'type0' => '/aspit2/portal/Top',                 //通常時
                 * - 'type1' => '/aspit/safetyfood/menu/default.asp', //トーホーフードサービス（portal_tfs）向け
                 * - 'type2' => '/aspit2/portal/Top',                 //ポケットフーズ（portal_p）向け
                 */
                'portal'      => [
                    'type0' => '/aspit2/portal/Top',
                    'type1' => '/aspit/safetyfood/menu/default.asp',
                    'type2' => '/aspit2/portal/Top',
                ],
                /**
                 * ログオン画面URL:
                 *
                 * - 'type0' => '/aspit2/logon/index',           //通常時
                 * - 'type1' => '/aspit/portal_tfs/default.asp', //トーホーフードサービス（portal_tfs）向け
                 * - 'type2' => '/aspit/portal_p/default.asp',   //ポケットフーズ（portal_p）向け
                 */
                'logon'       => [
                    'type0' => '/aspit2/logon/index',
                    'type1' => '/aspit/portal_tfs/default.asp',
                    'type2' => '/aspit/portal_p/default.asp',
                ],
                /**
                 * ログオン失敗時URL:
                 *
                 * - 'type0' => '/aspit2/logon/index',  //通常時
                 * - 'type1' => '/aspit2/logon/tfs',    //トーホーフードサービス（portal_tfs）向け
                 * - 'type2' => '/aspit2/logon/pocket', //ポケットフーズ（portal_p）向け
                 */
                'logonFail'   => [
                    'type0' => '/aspit2/logon/index',
                    'type1' => '/aspit2/logon/tfs',
                    'type2' => '/aspit2/logon/pocket',
                ],
                /**
                 * 簡単ログオン用URLベース:
                 *
                 * - 'asp' => '/aspit/', //ASP用
                 */
                'logonSimple' => [
                    'asp' => '/aspit/',
                    'php' => '/aspit2/'
                ],

                /**
                 * 検証処理用ＵＲＬベース
                 *
                 * - 'client' => '/aspit/portal/client_check.asp', //証明書チェックURL
                 */
                'check'       => [
                    'client' => '/aspit/portal/client_check.asp',
                ],

                /**
                 * 帳票出力用ＵＲＬベース
                 *
                 * - 'local'      => '/temprdf/',                        //ＡＰサーバ上の帳票フォルダ
                 * - 'fileServer' => '/AspFileBackup_Kaihatsu/temprdf/', //ファイルサーバ上の帳票フォルダ
                 */
                'pdf'         => [
                    'local'      => '/temprdf/',
                    'fileServer' => '/AspFileBackup_Kaihatsu/temprdf/',
                ],

                /**
                 * ファイルサーバURLベース
                 */
                'fileServer'  => '/AspFileBackup_Kaihatsu/',
            ],
        ],

        /**
         * DB接続用の設定:
         *
         * src\Enum\ConnectionNo.phpも参照。
         */
        'db'        => [
            /**
             * 通常接続の接続先設定:
             *
             * - dsn      ： データソース名(Data Source Name)。データベースに接続するために必要な情報。
             * - user     ： データソースのユーザー名。
             * - pass     ： データソースのパスワード。
             */
            'Standard' => [
                'dsn'  => 'sqlsrv:server=ASPITDBDEV2019;database=aspit',
                'user' => 'sa',
                'pass' => 'sa',
            ],
            /**
             * 国分機能用接続の接続先設定:
             *
             * - dsn      ： データソース名(Data Source Name)。データベースに接続するために必要な情報。
             * - user     ： データソースのユーザー名。
             * - pass     ： データソースのパスワード。
             */
            'Extend'   => [
                'dsn'  => 'sqlsrv:server=ASPITDBEXT2019;database=aspitdb',
                'user' => 'sa',
                'pass' => 'sa',
            ],
            /**
             * 勤怠用接続の接続先設定:
             *
             * - dsn      ： データソース名(Data Source Name)。データベースに接続するために必要な情報。
             * - user     ： データソースのユーザー名。
             * - pass     ： データソースのパスワード。
             */
            'Kintai'   => [
                'dsn'  => 'sqlsrv:server=ASPITDBDEV2019;database=aspit_kintai',
                'user' => 'sa',
                'pass' => 'sa',
            ],
            /**
             * 請求用接続の接続先設定:
             *
             * - dsn      ： データソース名(Data Source Name)。データベースに接続するために必要な情報。
             * - user     ： データソースのユーザー名。
             * - pass     ： データソースのパスワード。
             */
            'Seikyu'   => [
                'dsn'  => 'sqlsrv:server=ASPITDBEXT2019;database=aspit_seikyu',
                'user' => 'sa',
                'pass' => 'sa',
            ],
            /**
             * 受発注用接続の接続先設定（当面無効）:
             *
             * - dsn  ： データソース名(Data Source Name)。データベースに接続するために必要な情報。
             * - user ： データソースのユーザー名。
             * - pass ： データソースのパスワード。
             *
             * 'Order' => [
             * 'dsn'  => 'sqlsrv:server=aspitdbq2;database=aspitdb',
             * 'user' => 'sa',
             * 'pass' => 'sa',
             * ],
             */
        ],

        /**
         * Email関連の設定:
         *
         * - from ： 標準の送信元アドレス。
         */
        'Email'     => [
            'from' => 'aspit@cosmicb.co.jp',
        ],

        /**
         * バッチ関連の設定:
         */
        'batch'     => [
            /**
             * バッチ起動サービスの設定:
             *
             * - ip   ： IPアドレス。
             * - port ： ポート番号。
             */
            'StartService' => [
                'ip'   => '127.0.0.1',
                'port' => 54399,

            ],
        ],

        /**
         * チャットボット関連の設定:
         *
         * - id ： チャットボットの処理に渡すID
         */
        'chatbot'   => [
            'id' => '8b8f9609164a451eb206',
        ],

        /**
         * Fullstar関連の設定:
         *
         *  - id ： Fullstarの処理に渡すID
         */
        'fullstar'  => [
            'id' => '48452144-e98c-4903-af9c-43ec1ca8c41a',
        ],

        /**
         * 内部設定:
         *
         * 環境非依存の外部化してある設定
         */
        'inner'     => [
            /**
             * CSRFチェックを無効化するコントローラクラス:
             *
             * Aspit外部からのPOST要求を受け入れる可能性があるクラスのみリストアップする。
             * これらのコントローラーでは重要な業務処理を行ってはならない。
             */
            'disableControllerCsrfValidator' => [
                'App\Controller\LogonController',
                'App\Controller\Api\AuthController',
                'App\Controller\Food\Api\AizeController',
                'App\Controller\Food\Api\OneTimeTokenController',
                'App\Controller\Food\Kintai\TimeRecorderApiController',
                'App\Controller\Food\Kintai\JomonApiController',
                'App\Controller\Food\Kintai\Tbr241Controller',
            ],

            /**
             * 制限ログオンキーのリスト:
             *
             * 'timeRecorderId' ： タイムレコーダー（Tbf230）用。
             * 'termOfServiceId' ：「アスピット利用規約画面」用。
             */
            'restrictedLogonKey'             => [
                'timeRecorderId',
                'termOfServiceId',
            ],

            /**
             * AIZE API設定:
             *
             * - confidence_threshold ： 顔認証用閾値パラメータ
             */
            'aize'                           => [
                'confidence_threshold' => 0.6,
            ],

            /**
             * リトライ設定:
             */
            'retry'                          => [
                /**
                 * TMP_日別店舗別単価時間設定の作成リトライ用。
                 *
                 * 'maxCount' ： 最大リトライ回数（0～10の整数）
                 * 'waitSeconds' ： スリープ秒数（0～60の整数）
                 */
                'TankaTimeConfigDao'  => [
                    'maxCount'    => 3,
                    'waitSeconds' => 1,
                ],
                /**
                 * 勤怠共通バッチ起動リトライ用。
                 *
                 * 'maxCount' ： 最大リトライ回数（0～10の整数）
                 */
                'kickExeKintai2Batch' => [
                    'maxCount' => 3,
                ],
            ],
        ]
    ],
];
