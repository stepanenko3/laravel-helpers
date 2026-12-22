<?php

namespace Stepanenko3\LaravelHelpers\Tests;

use Error;
use ErrorException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class HelpersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Turn every notice/deprecation raised by the helpers into a failure,
        // so PHP 8.x deprecations in this package are caught.
        set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
            if (str_ends_with($errfile, '/src/helpers.php')) {
                throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
            }

            return false;
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();

        parent::tearDown();
    }

    #[Test]
    public function array_helpers(): void
    {
        $this->assertSame(
            ['a' => 1, 'c' => ['d' => 0]],
            arr_clean_empty_values(['a' => 1, 'b' => '', 'c' => ['d' => 0, 'e' => null], 'f' => []]),
        );
        $this->assertTrue(in_array_wildcard('foo.bar', ['baz', 'foo.*']));
        $this->assertFalse(in_array_wildcard('foo.bar', ['baz']));
        $this->assertSame('a, b and c', natural_language_join(['a', 'b', 'c']));
        $this->assertSame('a', natural_language_join(['a']));
        $this->assertSame('', natural_language_join([]));
        $this->assertSame('b', get_by_ascii('a', ['a', 'b']));
        $this->assertNull(get_by_ascii('', ['a']));
    }

    #[Test]
    public function string_helpers(): void
    {
        $this->assertSame('16:9', getAspectRatio(1920, 1080));
        $this->assertSame('JD', get_initials('John Doe'));
        $this->assertSame('ІП', get_initials('Іван Петренко'));
        $this->assertSame('black', contrast_color('#ffffff'));
        $this->assertSame('white', contrast_color('#000000'));
        $this->assertTrue(is_digit('123'));
        $this->assertFalse(is_digit('12.3'));
        $this->assertFalse(is_digit(true));
        $this->assertTrue(validateDate('2026-12-22'));
        $this->assertFalse(validateDate('2026-13-22'));
        $this->assertSame('1kg 500g', format_weight(1500));
        $this->assertSame('мир', mb_lcfirst('Мир'));
        $this->assertSame('Мир', mb_ucfirst('мир'));
        $this->assertSame('00000042', num_pad(42));
        $this->assertSame('00000042', get_order_id('42'));
        $this->assertSame('Title, page 2', seo_replace('Title , :page ,', ['page' => 'page 2']));
        $this->assertSame('1 234.50', number(1234.5, 2));
        $this->assertSame('snake_case_string', camel_to_snake_case('snakeCaseString'));
        $this->assertSame('fooBarBaz', dots_to_camel_case('foo.bar.baz'));
        $this->assertSame('FooBarBaz', dots_to_camel_case('foo.bar.baz', true));
        $this->assertSame('черновика', plural_word('черновик', 2, '|а|ов'));
        $this->assertSame('Перенесли 5 черновиков', plural_text('Перенесли 5 черновик%s', '|а|ов'));
        $this->assertSame('<p><b>x</b></p>', closetags('<p><b>x</b>'));
        $this->assertSame('Hello...', truncate_html('Hello world, this is long', 8));
        $this->assertSame('<p>Hello...</p>', truncate_html('<p>Hello world, this is long</p>', 8, ['html' => true]));
        $this->assertSame('файл', mb_pathinfo('/tmp/файл.txt', PATHINFO_FILENAME));
        $this->assertSame('файл.txt', mb_pathinfo('/tmp/файл.txt')['basename']);
        $this->assertSame('Hello...', truncate_html('Hello world, this is long', 12, ['exact' => false]));
        $this->assertSame('Helloworl...', truncate_html('Helloworldthisislong', 12, ['exact' => false]));
        $this->assertSame('dQw4w9WgXcQ', youtube_id('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('dQw4w9WgXcQ', youtube_id('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertNull(youtube_id('https://example.com/video'));
        $this->assertSame('дом', translit_to_ua('dom'));
        $this->assertSame('HelpersTest', class_basename($this));
        $this->assertSame('helpers_test', key_by_class(self::class));
        $this->assertNull(class_by_key('definitely_missing_model'));
    }

    #[Test]
    public function format_memory(): void
    {
        $this->assertSame('1.00 KB', formatMemory(1024));
        $this->assertSame('1.50 MB', formatMemory(1.5 * 1024 * 1024));
        $this->assertSame(['memory' => '1.00', 'unit' => 'GB'], formatMemory(1024 ** 3, asArray: true));
        $this->assertSame('0.00 B', formatMemory(0));
        $this->assertSame('512.00 B', formatMemory(512));
    }

    #[Test]
    public function utf8ize_converts_latin1_without_deprecations(): void
    {
        $this->assertSame('café', utf8ize("caf\xE9"));
        $this->assertSame(['a' => ['café']], utf8ize(['a' => ["caf\xE9"]]));
    }

    #[Test]
    public function random_code_does_not_trigger_deprecations(): void
    {
        $code = random_code(7);

        $this->assertSame(7, strlen($code));
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z][1-9A-HJ-NP-Z]{6}$/', $code);
    }

    #[Test]
    public function hashids(): void
    {
        $hash = hashid_encode(42);

        $this->assertNotSame('', $hash);
        $this->assertSame([42], hashid_decode($hash));
        $this->assertSame([42], hashid_decode(hashid_encode('42')));
    }

    #[Test]
    public function url_helpers(): void
    {
        $this->assertSame(
            'https://example.com/path?b=2#top',
            remove_query_param('https://example.com/path?a=1&b=2#top', 'a'),
        );
        $this->assertSame('https://example.com/path', remove_query_param('https://example.com/path', 'a'));

        $this->app->instance('request', Request::create('http://localhost/list?page=2'));
        $this->assertSame('http://localhost/list?page=2&sort=asc', toggle_url('sort', 'asc'));
        $this->assertSame('http://localhost/list?page=3', toggle_url('page', '3'));
        $this->assertSame('http://localhost/list', toggle_url('page'));

        $this->assertSame('localhost', domain());
        $this->assertStringEndsWith('/storage/a.txt', storage_url('a.txt', 'public'));
    }

    #[Test]
    public function encryption_round_trip(): void
    {
        $encrypted = url_data('secret');

        $this->assertNotSame('secret', $encrypted);
        $this->assertSame('secret', url_data($encrypted, 'decrypt'));
    }

    #[Test]
    public function ip_helpers(): void
    {
        $this->assertTrue(ipv4_in_range('192.168.1.10', '192.168.1.*'));
        $this->assertTrue(ipv4_in_range('10.0.0.5', '10.0.0.0/24'));
        $this->assertTrue(ipv4_in_range('10.0.0.5', '10.0.0.1-10.0.0.9'));
        $this->assertFalse(ipv4_in_range('10.0.1.5', ['10.0.0.0/24', '192.168.*.*']));
        $this->assertSame('127.0.0.1', get_ip());
    }

    #[Test]
    public function conditions(): void
    {
        $this->assertSame(90.0, apply_condition(100, '-10%'));
        $this->assertSame(110.0, apply_condition(100, '+10'));
        $this->assertSame(0.0, apply_condition(5, '-10'));
        $this->assertSame(100.0, apply_condition(100));
        $this->assertSame(0.0, apply_condition(-5));
    }

    #[Test]
    public function date_helpers(): void
    {
        $this->assertInstanceOf(Carbon::class, carbon('2026-12-22'));
        $this->assertSame('2026-12-22', carbon('2026-12-22')->toDateString());
        $this->assertSame(1_766_400_000, from_timestamp(1_766_400_000)->getTimestamp());
        $this->assertSame(1_766_400_000, from_timestamp('1766400000')->getTimestamp());

        // Kyiv at 12:00 UTC on 21 June is day, at 00:00 UTC it is night.
        $this->assertTrue(is_day(Carbon::create(2026, 6, 21, 12, 0, 0, 'UTC')->getTimestamp()));
        $this->assertTrue(is_night(Carbon::create(2026, 6, 21, 0, 0, 0, 'UTC')->getTimestamp()));
    }

    #[Test]
    public function geo_distance(): void
    {
        // Kyiv -> Lviv is ~468 km.
        $this->assertEqualsWithDelta(468_000, distance(50.4501, 30.5234, 49.8397, 24.0297), 5_000);
    }

    #[Test]
    public function uuid_helper(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', uuid());
        $this->assertSame('4', uuid(4)[14]);
        $this->assertSame('7', uuid(7)[14]);
    }

    #[Test]
    public function render_blade(): void
    {
        $this->assertSame('Hello World', renderBlade('Hello {{ $name }}', ['name' => 'World']));
    }

    #[Test]
    public function render_blade_rethrows_the_original_error(): void
    {
        $level = ob_get_level();

        try {
            renderBlade('{{ undefined_function_xyz() }}');
            $this->fail('Expected an exception.');
        } catch (Error $e) {
            $this->assertStringContainsString('undefined_function_xyz', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }

    #[Test]
    public function query_helpers(): void
    {
        $query = DB::table('users')->join('posts', 'posts.user_id', '=', 'users.id')->where('name', 'John');

        $this->assertSame('select * from "users" inner join "posts" on "posts"."user_id" = "users"."id" where "name" = \'John\'', get_query_raw($query));
        $this->assertTrue(is_query_joined($query, 'posts'));
        $this->assertFalse(is_query_joined($query, 'comments'));
        $this->assertFalse(is_query_joined(DB::table('users'), 'posts'));
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
    }
}
