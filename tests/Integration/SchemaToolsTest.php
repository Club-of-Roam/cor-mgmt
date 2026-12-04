<?php

declare(strict_types=1);
namespace Cor\Mgmt\Tests\Integration;
use Cor\Mgmt\WordPress\SchemaTools;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class SchemaJsonExit extends \RuntimeException {}
final class SchemaToolsTest extends TestCase {
    public function testExchangeConversionPreservesTheHistoricalLatin1Schema(): void {
        global $wpdb;
        $db = new \Cor\Mgmt\Infrastructure\WordPress\Schema\Database($wpdb);
        (new \Cor\Mgmt\Infrastructure\WordPress\Schema\Installer($db))->exchange();
        $table = $db->table('h3_mgmt_xchange');
        $holding = $db->table('exchange_synthetic_holding');
        $db->execute($db->prepare('RENAME TABLE %i TO %i', $table, $holding));
        try {
            $db->execute($db->prepare('CREATE TABLE %i (id int unsigned NOT NULL AUTO_INCREMENT, user_id int unsigned NOT NULL, message text NOT NULL, time timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY id (id)) ENGINE=MyISAM AUTO_INCREMENT=289 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci', $table));
            $db->execute($db->prepare('INSERT INTO %i (id,user_id,message,time) VALUES (12,1,%s,%s)', $table, "Grüße aus Köln\nSynthetic notice", '2001-02-03 04:05:06'));
            $storage = new \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeStorage($db);
            $before = $storage->report();
            $after = $storage->convert($before['fingerprint'], true, true);
            self::assertSame($before['content'], $after['content']);
            self::assertSame($before['schema'], $after['schema']);
            self::assertSame('InnoDB', $after['engine']);
            self::assertSame('289', $db->scalar($db->prepare('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table)));
        } finally {
            $db->execute($db->prepare('DROP TABLE IF EXISTS %i', $table));
            $db->execute($db->prepare('RENAME TABLE %i TO %i', $holding, $table));
            delete_option('cor_mgmt_exchange_engine');
        }
    }
    public function testExchangeConversionRequiresReviewAndMaintenanceAndPreservesData(): void {
        global $wpdb;
        $db = new \Cor\Mgmt\Infrastructure\WordPress\Schema\Database($wpdb);
        (new \Cor\Mgmt\Infrastructure\WordPress\Schema\Installer($db))->exchange();
        $table = $db->table('h3_mgmt_xchange');
        $storage = new \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeStorage($db);
        try {
            $db->execute($db->prepare('INSERT INTO %i (user_id,message,time) VALUES (0,%s,%s)', $table, 'Synthetic preservation test', '2001-02-03 04:05:06'));
            $before = $db->rows($db->prepare('SELECT * FROM %i ORDER BY id', $table));
            $db->execute($db->prepare('ALTER TABLE %i ENGINE=MyISAM', $table));
            ob_start();
            SchemaTools::render(\Cor\Mgmt\Domain\InstallationStatus::Ready);
            $html = ob_get_clean();
            self::assertStringContainsString('data-operation="exchange-review"', $html);
            self::assertStringContainsString('data-operation="exchange-convert"', $html);
            self::assertStringContainsString('data-backup', $html);
            self::assertStringContainsString('data-quiesced', $html);
            $_POST = ['nonce' => wp_create_nonce('cor-mgmt-schema'), 'operation' => 'exchange-review'];
            $review = $this->request();
            self::assertTrue($review['success']);
            self::assertSame('MyISAM', $review['data']['engine']);
            self::assertArrayNotHasKey('content', $review['data']);
            self::assertSame($before, $db->rows($db->prepare('SELECT * FROM %i ORDER BY id', $table)));
            $_POST['operation'] = 'exchange-convert';
            $_POST['exchange_fingerprint'] = $review['data']['exchange_fingerprint'];
            foreach ([['0','0'],['1','0'],['0','1']] as [$backup, $stopped]) {
                $_POST['backup'] = $backup; $_POST['quiesced'] = $stopped;
                self::assertSame('maintenance_prerequisites', $this->request()['data']['code']);
                self::assertSame('MyISAM', $storage->report()['engine']);
            }
            $_POST['backup'] = $_POST['quiesced'] = '1';
            $_POST['exchange_fingerprint'] = str_repeat('0', 64);
            self::assertSame('exchange_storage_changed', $this->request()['data']['code']);
            $_POST['exchange_fingerprint'] = $review['data']['exchange_fingerprint'];
            self::assertTrue($this->request()['success']);
            self::assertSame('InnoDB', $storage->report()['engine']);
            self::assertFalse($storage->pending());
            self::assertSame($before, $db->rows($db->prepare('SELECT * FROM %i ORDER BY id', $table)));
            ob_start();
            SchemaTools::render(\Cor\Mgmt\Domain\InstallationStatus::Ready);
            $html = ob_get_clean();
            self::assertStringContainsString('Exchange storage uses InnoDB.', $html);
            self::assertStringNotContainsString('data-operation="exchange-convert"', $html);
            $current = $storage->report();
            $storage->convert($current['fingerprint'], true, true);
            self::assertSame($current, $storage->report());
        } finally {
            $db->execute($db->prepare('ALTER TABLE %i ENGINE=InnoDB', $table));
            $db->execute($db->prepare('DELETE FROM %i WHERE user_id=0 AND message=%s', $table, 'Synthetic preservation test'));
            delete_option('cor_mgmt_exchange_engine');
        }
    }

    public function testExchangeInterruptedVerificationBlocksWritesAndCanResume(): void {
        global $wpdb;
        $db = new \Cor\Mgmt\Infrastructure\WordPress\Schema\Database($wpdb);
        (new \Cor\Mgmt\Infrastructure\WordPress\Schema\Installer($db))->exchange();
        $storage = new \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeStorage($db);
        $before = $storage->report();
        try {
            $db->setOption('cor_mgmt_exchange_engine', json_encode(['state' => 'verifying', 'content' => $before['content'], 'schema' => $before['schema'], 'count' => $before['count']], JSON_THROW_ON_ERROR));
            self::assertTrue($storage->pending());
            try {
                \Cor\Mgmt\WordPress\ExchangeBoundary::manager()->save(get_current_user_id(), 0, 'Must not write', 'unused');
                self::fail('Unverified storage accepted a write');
            } catch (\Cor\Mgmt\Application\Communication\CommunicationException $error) {
                self::assertSame('exchange_storage_review_required', $error->getMessage());
            }
            $storage->convert($before['fingerprint'], true, true);
            self::assertFalse($storage->pending());
            self::assertSame($before, $storage->report());
        } finally {
            delete_option('cor_mgmt_exchange_engine');
        }
    }

    public function testExchangeInterruptedVerificationRejectsChangedContent(): void {
        global $wpdb;
        $db = new \Cor\Mgmt\Infrastructure\WordPress\Schema\Database($wpdb);
        (new \Cor\Mgmt\Infrastructure\WordPress\Schema\Installer($db))->exchange();
        $storage = new \Cor\Mgmt\Infrastructure\WordPress\Schema\ExchangeStorage($db);
        $before = $storage->report();
        try {
            $db->setOption('cor_mgmt_exchange_engine', json_encode(['state' => 'verifying', 'content' => str_repeat('0', 64), 'schema' => $before['schema'], 'count' => $before['count']], JSON_THROW_ON_ERROR));
            try {
                $storage->convert($before['fingerprint'], true, true);
                self::fail('Changed content was accepted');
            } catch (\Cor\Mgmt\Application\Migration\MigrationException $error) {
                self::assertSame('exchange_storage_review_required', $error->getMessage());
            }
            self::assertTrue($storage->pending());
        } finally {
            delete_option('cor_mgmt_exchange_engine');
        }
    }
    private array $post;
    private array $server;
    private int $user;
    protected function setUp(): void {
        $this->post=$_POST; $this->server=$_SERVER; $this->user=get_current_user_id();
        $_POST=[]; $_SERVER['REQUEST_METHOD']='POST';
        wp_set_current_user(get_user_by('login','synthetic_admin')->ID);
    }
    protected function tearDown(): void { $_POST=$this->post; $_SERVER=$this->server; wp_set_current_user($this->user); }
    private function request(): array {
        $ajax=static fn()=>true;
        $die=static fn()=>static function () { throw new SchemaJsonExit(); };
        add_filter('wp_doing_ajax',$ajax); add_filter('wp_die_ajax_handler',$die);
        ob_start();
        try { SchemaTools::request(); self::fail('JSON response did not terminate'); }
        catch (SchemaJsonExit) { $body=ob_get_contents(); }
        finally { ob_end_clean(); remove_filter('wp_doing_ajax',$ajax); remove_filter('wp_die_ajax_handler',$die); }
        return json_decode($body,true,512,JSON_THROW_ON_ERROR);
    }
    #[DataProvider('invalidRequests')]
    public function testSchemaBoundaryRejectsInvalidRequestsWithoutMigration(string $method,bool $admin,$nonce,$operation,string $expected): void {
        global $wpdb;
        $before=$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cor_mgmt_migration_runs");
        $_SERVER['REQUEST_METHOD']=$method;
        $_POST=['nonce'=>$nonce==='valid'?wp_create_nonce('cor-mgmt-schema'):$nonce,'operation'=>$operation];
        if (!$admin) { wp_set_current_user(0); }
        $result=$this->request();
        self::assertFalse($result['success']); self::assertSame($expected,$result['data']['code']);
        self::assertSame($before,$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cor_mgmt_migration_runs"));
    }
    public static function invalidRequests(): array {
        return [
            ['GET',true,'valid','exchange-convert','post_required'],['POST',false,'valid','exchange-convert','forbidden'],['POST',true,'wrong','exchange-convert','invalid_nonce'],
            ['GET',true,'valid','exchange-review','post_required'],['POST',false,'valid','exchange-review','forbidden'],['POST',true,'wrong','exchange-review','invalid_nonce'],
            ['GET',true,'valid','archive-setup','post_required'],['POST',false,'valid','archive-setup','forbidden'],['POST',true,'wrong','archive-setup','invalid_nonce'],
            ['GET',true,'valid','mail-queue-setup','post_required'],['POST',false,'valid','mail-queue-setup','forbidden'],['POST',true,'wrong','mail-queue-setup','invalid_nonce'],
            ['GET',true,'valid','communication-setup','post_required'],['POST',false,'valid','communication-setup','forbidden'],['POST',true,'wrong','communication-setup','invalid_nonce'],
            ['GET',true,'valid','donation-setup','post_required'],['POST',false,'valid','donation-setup','forbidden'],['POST',true,'wrong','donation-setup','invalid_nonce'],
            ['GET',true,'valid','donation-audit','post_required'],['POST',false,'valid','donation-audit','forbidden'],['POST',true,'wrong','donation-audit','invalid_nonce'],
            ['GET',true,'valid','results-setup','post_required'],['POST',false,'valid','results-setup','forbidden'],['POST',true,'wrong','results-setup','invalid_nonce'],
            ['GET',true,'valid','participation-setup','post_required'],['POST',false,'valid','participation-setup','forbidden'],['POST',true,'wrong','participation-setup','invalid_nonce'],
            ['GET',true,'valid','preflight','post_required'],['POST',false,'valid','preflight','forbidden'],
            ['POST',true,'wrong','preflight','invalid_nonce'],['POST',true,[],'preflight','invalid_nonce'],
            ['POST',true,'valid',[],'invalid_operation'],['POST',true,'valid','drop','invalid_operation'],
            ['POST',true,'valid','start','maintenance_prerequisites'],['POST',true,'valid','step','maintenance_prerequisites'],
        ];
    }
    public function testDonationSetupAndReadOnlyAggregateAudit(): void {
        $_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'donation-setup'];self::assertTrue($this->request()['success']);
        global $wpdb;$before=$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cor_mgmt_donation_history");
        $_POST['operation']='donation-audit';$result=$this->request();self::assertTrue($result['success']);self::assertTrue($result['data']['read_only']);
        self::assertSame('unresolved_without_source_provenance',$result['data']['historical_units']);self::assertArrayNotHasKey('session_hash',$result['data']);self::assertSame($before,$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cor_mgmt_donation_history"));
    }
    public function testArchiveSetupIsSeparateRepeatableAndDoesNotStartMaintenance(): void {
        global $wpdb;
        $db = new \Cor\Mgmt\Infrastructure\WordPress\Schema\Database($wpdb);
        $manifest = $db->option('cor_mgmt_archive_install');
        self::assertNotNull($manifest);
        $tables = array_keys(\Cor\Mgmt\Infrastructure\WordPress\Schema\Catalogue::legacy()
            + \Cor\Mgmt\Infrastructure\WordPress\Schema\ArchiveSchema::definitions());
        $counts = static function () use ($db, $tables): array {
            $result = [];
            foreach ($tables as $table) {
                $result[$table] = $db->scalar($db->prepare('SELECT COUNT(*) FROM %i', $db->table($table)));
            }
            return $result;
        };
        $before = $counts();
        $generation = $db->option('cor_mgmt_runtime_generation');
        try {
            $db->execute($db->prepare('DELETE FROM %i WHERE option_name=%s', $wpdb->options, 'cor_mgmt_archive_install'));
            ob_start();
            \Cor\Mgmt\WordPress\Lifecycle::notice();
            $notice = ob_get_clean();
            self::assertStringContainsString('Archive storage requires setup', $notice);
            ob_start();
            SchemaTools::render(\Cor\Mgmt\Domain\InstallationStatus::Ready);
            $html = ob_get_clean();
            self::assertStringContainsString('data-operation="archive-setup"', $html);
            self::assertLessThan(strpos($html, 'data-backup'), strpos($html, 'data-operation="archive-setup"'));
            ob_start();
            \Cor\Mgmt\WordPress\ArchiveBoundary::page();
            $html = ob_get_clean();
            self::assertStringContainsString('Open system status for archive storage setup', $html);
            self::assertStringNotContainsString('value="archive-setup"', $html);
            $_POST = ['nonce' => wp_create_nonce('cor-mgmt-schema'), 'operation' => 'archive-setup'];
            $collision = $this->request();
            self::assertFalse($collision['success']);
            self::assertSame('table_name_collision', $collision['data']['code']);
            // Restore ownership after checking the missing-manifest presentation.
            // Existing tables without their owner manifest must not be adopted.
            $db->setOption('cor_mgmt_archive_install', $manifest);
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $_POST = ['nonce' => wp_create_nonce('cor-mgmt-schema'), 'operation' => 'archive-setup'];
                $result = $this->request();
                self::assertTrue($result['success']);
                self::assertTrue($result['data']['reload']);
                self::assertTrue(\Cor\Mgmt\Infrastructure\WordPress\Schema\ArchiveSchema::ready($db));
                self::assertSame($before, $counts());
                self::assertSame($generation, $db->option('cor_mgmt_runtime_generation'));
            }
            ob_start();
            SchemaTools::render(\Cor\Mgmt\Domain\InstallationStatus::Ready);
            $html = ob_get_clean();
            self::assertStringNotContainsString('data-operation="archive-setup"', $html);
        } finally {
            if ($manifest !== null) { $db->setOption('cor_mgmt_archive_install', $manifest); }
            else { $db->execute($db->prepare('DELETE FROM %i WHERE option_name=%s', $wpdb->options, 'cor_mgmt_archive_install')); }
        }
    }
    public function testCommunicationSetupIsExplicitAndRepeatable(): void {
        $_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'communication-setup'];self::assertTrue($this->request()['success']);self::assertTrue($this->request()['success']);
    }
    public function testMailQueueSetupIsExplicitAndRepeatableWithoutDispatch(): void {
        $before=$GLOBALS['cor_test_mail'];$_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'mail-queue-setup'];self::assertTrue($this->request()['success']);self::assertTrue($this->request()['success']);self::assertSame($before,$GLOBALS['cor_test_mail']);self::assertFalse(wp_next_scheduled('cor_mgmt_process_mail_queue'));
    }
    public function testAuthorizedResultsSetupIsExplicitAndIdempotent(): void {
        $_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'results-setup'];
        $result=$this->request();self::assertTrue($result['success']);self::assertTrue($result['data']['reload']);
    }
    public function testAuthorizedPreflightReturnsOnlyAggregateReport(): void {
        $_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'preflight'];
        $result=$this->request();
        self::assertTrue($result['success']); self::assertCount(9,$result['data']['tables']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/',$result['data']['fingerprint']);
        foreach ($result['data']['tables'] as $table) { self::assertSame(['count','hash'],array_keys($table)); }
        self::assertArrayNotHasKey('schema',$result['data']); self::assertArrayNotHasKey('rows',$result['data']);
    }
    public function testCompletedFreshInstallRepeatsWithoutResetOverAjax(): void {
        $_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'install'];
        global $wpdb;
        $wpdb->insert($wpdb->prefix.'h3_mgmt_teams',['team_name'=>'Synthetic retained team']);
        $id=$wpdb->insert_id;
        try { $result=$this->request();
        self::assertSame('Synthetic retained team',$wpdb->get_var($wpdb->prepare("SELECT team_name FROM {$wpdb->prefix}h3_mgmt_teams WHERE id=%d",$id))); }
        finally { $wpdb->delete($wpdb->prefix.'h3_mgmt_teams',['id'=>$id]); }
        // The already completed fresh installation is safely repeatable, never a reset.
        self::assertTrue($result['success']); self::assertTrue($result['data']['reload']);
    }
    public function testLegacyRuntimeRejectsAnAlreadySelectedOrNewerStorageGeneration(): void {
        global $wpdb;
        $db=new \Cor\Mgmt\Infrastructure\WordPress\Schema\Database($wpdb);
        try {
            $db->setOption('cor_mgmt_active_generation',str_repeat('a',32));
            self::assertFalse(\Cor\Mgmt\WordPress\Lifecycle::ready());
            self::assertSame('cor_mgmt_storage_review',\Cor\Mgmt\WordPress\Lifecycle::activate()->get_error_code());
            $db->setOption('cor_mgmt_active_generation',''); $db->setOption('cor_mgmt_storage_version','999.0');
            self::assertFalse(\Cor\Mgmt\WordPress\Lifecycle::ready());
            self::assertSame('cor_mgmt_storage_review',\Cor\Mgmt\WordPress\Lifecycle::activate()->get_error_code());
        } finally {
            $db->setOption('cor_mgmt_storage_version',\Cor\Mgmt\Infrastructure\WordPress\Schema\Catalogue::STORAGE_VERSION);
            $db->execute($db->prepare('DELETE FROM %i WHERE option_name=%s',$wpdb->options,'cor_mgmt_active_generation')); wp_cache_flush();
        }
    }

    public function testParticipationSetupIsExplicitAndIdempotentOverAjax(): void {
        global $wpdb;
        $before=$wpdb->get_results("SELECT * FROM {$wpdb->prefix}h3_mgmt_invitations ORDER BY id",ARRAY_A);
        $_POST=['nonce'=>wp_create_nonce('cor-mgmt-schema'),'operation'=>'participation-setup'];
        $result=$this->request();self::assertTrue($result['success']);self::assertTrue($result['data']['reload']);
        self::assertSame($before,$wpdb->get_results("SELECT * FROM {$wpdb->prefix}h3_mgmt_invitations ORDER BY id",ARRAY_A));
    }

}
