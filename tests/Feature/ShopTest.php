<?php

namespace Tests\Feature;

use App\Models\Product;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private const UUID = '01a1ba6f-f4d6-7143-ac84-9376f520eef8';

    private const DOWN = 'Medicine details are not available right now.';

    /** @var list<array{request: Request}> the calls the SDK made */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.oushodh.key' => 'test-key', 'services.oushodh.url' => 'https://api.test']);
        $this->answers();
    }

    /** The SDK gets these answers in order and never touches the network. */
    private function answers(mixed ...$queue): void
    {
        $this->app->bind('oushodh.http', function () use ($queue) {
            $stack = HandlerStack::create(new MockHandler($queue));
            $stack->push(Middleware::history($this->sent));

            return $stack;
        });
    }

    private static function answer(array $body, int $status = 200, array $headers = []): Response
    {
        return new Response($status, $headers, json_encode($body));
    }

    private static function error(int $status, string $code, array $headers = []): Response
    {
        return self::answer(['error' => ['code' => $code, 'message' => 'x']], $status, $headers);
    }

    private static function medicine(array $over = []): array
    {
        return $over + [
            'id' => 'MED-000001', 'uuid' => self::UUID, 'brand' => 'Napa', 'product_name' => 'Napa 500 mg Tablet',
            'product_image' => 'https://api.test/v1/images/abc123.jpg', 'images' => [], 'unit' => null, 'size' => null, 'unit_prices' => [],
            'prices' => ['currency' => 'BDT', 'unit' => ['amount' => 1.2, 'source' => 'dgda'], 'sizes' => [], 'strip' => null, 'packs' => []],
            'dosage_form' => 'Tablet', 'strength' => '500 mg', 'generic_name' => 'Paracetamol', 'dgda_listed' => true,
            'manufacturer' => ['id' => 39, 'name' => 'Beximco Pharmaceuticals PLC.'], 'last_updated' => '2026-12-23T19:39:19Z',
        ];
    }

    private static function product(array $over = []): Product
    {
        return Product::create($over + ['sku' => '1001', 'label' => 'Napa tablets', 'oushodh_uuid' => self::UUID, 'price' => 1.5, 'stock' => 40]);
    }

    public function test_search_gives_short_rows_and_sends_the_key_only_to_the_api(): void
    {
        $this->answers(self::answer(['items' => [self::medicine()], 'total' => 1]));

        $this->getJson('/search?q=napa')->assertOk()->assertExactJson(['items' => [[
            'uuid' => self::UUID, 'product_name' => 'Napa 500 mg Tablet', 'generic_name' => 'Paracetamol', 'manufacturer' => 'Beximco Pharmaceuticals PLC.',
        ]]])->assertDontSee('test-key');

        $request = $this->sent[0]['request'];
        $this->assertSame('https://api.test/v1/medicines/search?q=napa&limit=10', (string) $request->getUri());
        $this->assertSame('Bearer test-key', $request->getHeaderLine('Authorization'));
        $this->assertDatabaseEmpty('products');
    }

    public function test_a_short_search_calls_nothing(): void
    {
        $this->getJson('/search?q=na')->assertStatus(400)->assertJsonPath('error', 'Type at least 3 letters.');
        $this->getJson('/search?q[]=napa')->assertStatus(400);

        $this->assertCount(0, $this->sent);
    }

    public function test_the_app_works_without_a_key_and_says_what_to_do(): void
    {
        config(['services.oushodh.key' => '']);
        self::product();

        $this->get('/')->assertOk()->assertSee('OUSHODH_API_KEY')->assertSee('https://app.oushodh.dev/keys');
        $this->get('/products/1001')->assertOk()->assertSee(self::DOWN);
        $this->getJson('/search?q=napa')->assertStatus(503)
            ->assertJsonPath('error', 'Set OUSHODH_API_KEY in .env, then start again. Get a free key: https://app.oushodh.dev/keys');

        $this->assertCount(0, $this->sent);
    }

    public function test_a_product_page_shows_live_details_and_saves_none(): void
    {
        self::product();
        $this->answers(self::answer(self::medicine()));

        $this->get('/products/1001')->assertOk()
            ->assertSee('Tk 1.50')
            ->assertSee('Paracetamol')
            ->assertSee('Tk 1.20')->assertSee('Source: DGDA price list')
            ->assertSee('24 Dec, 2026') // 19:39 UTC is the next day in Dhaka
            ->assertSee('/images/abc123.jpg')->assertDontSee('api.test')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertStringNotContainsString('Paracetamol', Product::all()->toJson());
    }

    public function test_a_null_is_left_out(): void
    {
        self::product();
        $prices = ['currency' => 'BDT', 'unit' => null, 'sizes' => [], 'strip' => null, 'packs' => []];
        $this->answers(self::answer(self::medicine(['strength' => null, 'manufacturer' => null, 'product_image' => null, 'prices' => $prices])));

        $this->get('/products/1001')->assertOk()
            ->assertDontSee('Strength')->assertDontSee('Manufacturer')->assertDontSee('MRP')->assertDontSee('<img', false);
    }

    public function test_every_value_is_escaped(): void
    {
        self::product(['label' => '<script>label</script>']);
        $this->answers(self::answer(self::medicine(['product_name' => '<b>Napa</b>', 'generic_name' => '<i>x</i>'])));

        $this->get('/products/1001')->assertDontSee('<script>label', false)->assertDontSee('<b>Napa', false)->assertDontSee('<i>x', false);
    }

    public function test_the_page_still_opens_when_the_api_is_down(): void
    {
        self::product();
        $this->answers(...array_fill(0, 3, self::error(500, 'internal', ['X-Request-Id' => 'req-1'])));
        Event::fake([MessageLogged::class]);

        $this->get('/products/1001')->assertOk()->assertSee('Napa tablets')->assertSee('Tk 1.50')->assertSee(self::DOWN);

        $this->assertCount(3, $this->sent);
        Event::assertDispatched(fn (MessageLogged $log) => $log->context === [
            'status' => 500, 'code' => 'internal', 'request_id' => 'req-1',
        ]);
    }

    public function test_the_page_still_opens_when_nothing_answers(): void
    {
        self::product();
        $this->answers(...array_fill(0, 3, new ConnectException('no answer', new Request('GET', '/'))));

        $this->get('/products/1001')->assertOk()->assertSee(self::DOWN);
    }

    public function test_a_short_rate_limit_is_waited_for(): void
    {
        $this->answers(self::error(429, 'rate_limited', ['Retry-After' => '1']), self::answer(['items' => [], 'total' => 0]));

        $this->getJson('/search?q=napa')->assertOk();

        $this->assertCount(2, $this->sent);
    }

    #[DataProvider('longLimits')]
    public function test_a_long_limit_is_never_retried(string $code, string $seconds): void
    {
        $this->answers(self::error(429, $code, ['Retry-After' => $seconds]));

        $this->getJson('/search?q=napa')->assertStatus(503);

        $this->assertCount(1, $this->sent);
    }

    public static function longLimits(): array
    {
        return [['rate_limited', '6'], ['quota_exceeded', '3'], ['daily_search_limit', '3'], ['sweep_paused', '3']];
    }

    public function test_a_merged_medicine_gets_its_new_id(): void
    {
        $product = self::product();
        $kept = '01a1ba6f-f258-7524-8967-572db5b736fc';
        $this->answers(self::answer(self::medicine(['uuid' => $kept])));

        $this->get('/products/1001')->assertOk();

        $this->assertSame($kept, $product->refresh()->oushodh_uuid);
    }

    public function test_pictures_pass_through_this_app_without_the_key(): void
    {
        $picture = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkmHemHgAEcAIgf8k9XQAAAABJRU5ErkJggg==');
        $this->answers(new Response(200, [], $picture));

        $this->get('/images/abc123.png')->assertOk()->assertContent($picture)->assertHeader('Content-Type', 'image/png');

        $this->assertSame('https://api.test/v1/images/abc123.png', (string) $this->sent[0]['request']->getUri());
        $this->assertFalse($this->sent[0]['request']->hasHeader('Authorization'));
    }

    public function test_a_bad_picture_name_is_refused(): void
    {
        foreach (['..', '.env', 'a%20b.jpg', 'a%0A', '%2e%2e%2fmeta'] as $name) {
            $this->get('/images/'.$name)->assertNotFound();
        }

        $this->assertCount(0, $this->sent);
    }

    public function test_an_answer_that_is_not_a_picture_is_refused(): void
    {
        $this->answers(new Response(200, [], '<html>'));

        $this->get('/images/abc123.jpg')->assertNotFound();
    }

    public function test_adding_a_product_saves_the_id_and_your_own_fields(): void
    {
        $form = ['oushodh_uuid' => self::UUID, 'sku' => 'N-1', 'label' => 'Napa', 'price' => '1.50', 'stock' => '10'];

        $this->post('/products', $form)->assertRedirect('/products/N-1');
        $this->assertDatabaseHas('products', $form);

        $this->from('/add-product')->post('/products', $form)->assertSessionHasErrors('sku');
        $this->post('/products', ['oushodh_uuid' => '', 'price' => '-1'] + $form)->assertSessionHasErrors(['oushodh_uuid', 'price']);
        $this->assertDatabaseCount('products', 1);
        $this->followingRedirects()->from('/add-product')->post('/products', ['oushodh_uuid' => 'x'] + $form)
            ->assertSee('Search for the medicine and pick it from the list.');
    }
}
