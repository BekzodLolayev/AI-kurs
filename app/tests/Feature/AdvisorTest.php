<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Advisor\Advisor;
use App\Advisor\AnswerFilter;
use App\Advisor\ClientFactory;
use App\Advisor\Connection;
use App\Advisor\Knowledge;
use App\Advisor\PdfText;
use App\Advisor\Visitor;
use App\Enums\AdvisorModel;
use App\Enums\AdvisorOutcome;
use App\Enums\AdvisorProvider;
use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\AdvisorFact;
use App\Models\AdvisorQuestion;
use App\Models\AdvisorSettings;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\MoonShine\Pages\AdvisorSettingsPage;
use App\MoonShine\Resources\AdvisorFactResource;
use App\MoonShine\Resources\AdvisorQuestionResource;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as Sent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class AdvisorTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'sk-ant-sinov-kaliti-0123456789-WXYZ';

    private Course $course;

    private Lesson $first;

    private Lesson $second;

    /** @var array<int, array{request: RequestInterface}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('uz');

        $this->course = Course::factory()->create(['title' => 'Docker kursi', 'status' => CourseStatus::Published, 'is_sequential' => true]);
        $module = $this->course->modules()->create(['title' => 'Kirish moduli']);
        $this->first = $module->lessons()->create(['title' => 'Birinchi dars', 'body' => 'MATN-BIR image haqida', 'position' => 1]);
        $this->second = $module->lessons()->create(['title' => 'Ikkinchi dars', 'body' => 'MATN-IKKI volume haqida', 'position' => 2]);
        $quiz = $module->quizzes()->create(['title' => 'Yakuniy test', 'pass_percent' => 70, 'max_attempts' => 3, 'position' => 3]);
        $question = $quiz->questions()->create(['text' => 'MAXFIY-SAVOL', 'type' => 'single']);
        $question->answers()->create(['text' => 'MAXFIY-JAVOB', 'is_correct' => true]);
    }

    /** @param  array<string, mixed>|null  $connection */
    private function ready(array $more = [], AdvisorProvider $provider = AdvisorProvider::Claude, ?array $connection = null): AdvisorSettings
    {
        $settings = new AdvisorSettings($more);
        $settings->connect($provider, $connection ?? ['key' => self::KEY]);
        $settings->save();

        return $settings;
    }

    /** Claude API o'rniga tayyor javoblar. */
    private function api(Response ...$responses): void
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));
        $http = new Guzzle(['handler' => $stack, 'http_errors' => false]);

        $this->app->instance(ClientFactory::class, new class($http) extends ClientFactory
        {
            public function __construct(private Guzzle $http) {}

            public function make(string $key): Client
            {
                return new Client(apiKey: $key, requestOptions: ['transporter' => $this->http, 'streamingTransporter' => $this->http, 'maxRetries' => 0]);
            }
        });
    }

    /** @param  list<string>  $parts */
    private function reply(array $parts, string $stop = 'end_turn', bool $isComplete = true): Response
    {
        $usage = ['input_tokens' => 100, 'cache_creation_input_tokens' => 1000, 'cache_read_input_tokens' => 2000, 'output_tokens' => 1];
        $events = [
            ['type' => 'message_start', 'message' => ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-sonnet-5-6', 'content' => [], 'stop_reason' => null, 'stop_sequence' => null, 'usage' => $usage]],
            ['type' => 'content_block_start', 'index' => 0, 'content_block' => ['type' => 'text', 'text' => '']],
            ...array_map(fn (string $text) => ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => $text]], $parts),
        ];
        if ($isComplete) {
            array_push($events,
                ['type' => 'content_block_stop', 'index' => 0],
                ['type' => 'message_delta', 'delta' => ['stop_reason' => $stop, 'stop_sequence' => null], 'usage' => ['output_tokens' => 50]],
                ['type' => 'message_stop'],
            );
        }

        return new Response(200, ['Content-Type' => 'text/event-stream'], implode('', array_map(
            fn (array $event) => "event: {$event['type']}\ndata: ".json_encode($event)."\n\n",
            $events,
        )));
    }

    private function ask(string $question = 'Docker nima?', ?string $conversation = null): TestResponse
    {
        return $this->postJson('/maslahatchi', ['question' => $question, 'conversation' => $conversation ?? (string) Str::uuid()]);
    }

    /** @return list<array<string, mixed>> */
    private function events(TestResponse $response): array
    {
        return array_map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), explode("\n", trim($response->assertOk()->streamedContent())));
    }

    private function body(int $i = 0): array
    {
        return json_decode((string) $this->sent[$i]['request']->getBody(), true);
    }

    private function knowledge(?User $learner = null, ?User $staff = null, string $question = 'Docker'): Knowledge
    {
        $this->app['auth']->forgetGuards();
        $learner && $this->actingAs($learner, 'web');
        $staff && $this->actingAs($staff, 'moonshine');
        $request = Request::create('/');
        $request->setLaravelSession($this->app['session.store']);

        return new Knowledge(Visitor::current($request), $question);
    }

    private function enrolled(): User
    {
        $user = User::factory()->create();
        $this->course->enrollments()->forceCreate(['user_id' => $user->id]);

        return $user;
    }

    public function test_answer_streams_and_is_stored(): void
    {
        $this->ready();
        $this->api($this->reply(['Docker **ka', "nteyner** <b>.\n<sou", "rces>K{$this->course->id},K999</sources>"]));

        $events = $this->events($this->ask());

        $this->assertSame("Docker **kanteyner** <b>.\n", implode('', array_column($events, 'text')));
        $done = end($events);
        $this->assertSame('done', $done['type']);
        $this->assertStringContainsString('<strong>kanteyner</strong> &lt;b&gt;.', $done['html']);
        $this->assertSame([['title' => 'Docker kursi', 'url' => route('courses.show', $this->course)]], $done['sources']);

        $row = AdvisorQuestion::query()->sole();
        $this->assertSame(AdvisorOutcome::Answered, $row->outcome);
        $this->assertSame(3100, $row->input_tokens);
        // 100 × 2 + 50 × 10 + 1000 × 2,5 + 2000 × 0,1
        $this->assertSame(3400, $row->cost);
        $this->assertNull($row->user_id);

        $body = $this->body();
        $this->assertSame('claude-sonnet-5-6', $body['model']);
        $this->assertSame('default', $body['fallbacks']);
        $this->assertSame(['type' => 'ephemeral'], $body['system'][0]['cache_control']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertArrayNotHasKey('thinking', $body);
        $this->assertSame('Bearer '.self::KEY, $this->sent[0]['request']->getHeaderLine('Authorization'));
    }

    public function test_haiku_is_asked_without_fallback(): void
    {
        $this->ready([], AdvisorProvider::Claude, ['key' => self::KEY, 'model' => AdvisorModel::Haiku->value]);
        $this->api($this->reply(['Ha.']));
        $this->events($this->ask());

        $this->assertArrayNotHasKey('fallbacks', $this->body());
    }

    public function test_guest_text_never_reaches_the_model_with_closed_lessons_or_tests(): void
    {
        $guest = $this->knowledge();
        $this->assertStringContainsString('Docker kursi', $guest->common);
        $this->assertStringContainsString('Birinchi dars', $guest->common);
        $this->assertSame('', $guest->personal);

        $learner = $this->knowledge($this->enrolled());
        $this->assertStringContainsString('MATN-BIR', $learner->personal);
        $this->assertStringContainsString('0% o\'tilgan', $learner->personal);

        foreach ([$guest, $learner, $this->knowledge(User::factory()->create())] as $knowledge) {
            $this->assertStringNotContainsString('MATN-IKKI', $knowledge->common.$knowledge->personal);
            $this->assertStringNotContainsString('MAXFIY', $knowledge->common.$knowledge->personal);
        }
    }

    public function test_preview_lesson_is_read_only_after_sign_in(): void
    {
        $this->first->update(['is_preview' => true]);

        $this->assertSame('', $this->knowledge()->personal);
        $this->assertStringContainsString('MATN-BIR', $this->knowledge(User::factory()->create())->personal);
    }

    public function test_draft_course_is_unknown_to_everyone(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->course->returnToDraft();
        $all = $this->knowledge()->common.$this->knowledge(null, $admin)->common.$this->knowledge(null, $admin)->personal;

        $this->assertStringNotContainsString('Docker kursi', $all);
    }

    public function test_staff_reads_lessons_but_not_test_answers(): void
    {
        $knowledge = $this->knowledge(null, User::factory()->create(['role' => UserRole::Admin]));

        $this->assertStringContainsString('MATN-IKKI', $knowledge->personal);
        $this->assertStringNotContainsString('MAXFIY', $knowledge->common.$knowledge->personal);
    }

    public function test_links_lead_only_where_the_person_may_go(): void
    {
        $knowledge = $this->knowledge($this->enrolled());

        $this->assertSame([
            ['title' => 'Birinchi dars', 'url' => route('lessons.show', [$this->course, $this->first])],
            ['title' => 'Ikkinchi dars', 'url' => route('courses.show', $this->course)],
        ], $knowledge->sources(["D{$this->first->id}", "D{$this->second->id}", 'D777', 'https://yomon.example']));
    }

    public function test_pdf_text_is_read_once_and_removed_with_the_file(): void
    {
        Storage::fake('local');
        Process::fake(['*' => Process::result("Birinchi bet MATN-PDF\fIkkinchi bet\f")]);
        Storage::disk('local')->put('lesson-files/a.pdf', '%PDF');
        $file = $this->first->files()->create(['title' => "Qo'llanma", 'path' => 'lesson-files/a.pdf']);
        $user = $this->enrolled();

        $this->assertStringContainsString("Birinchi dars, fayl: Qo'llanma, 1-bet\nBirinchi bet MATN-PDF", $this->knowledge($user)->personal);
        $this->assertStringContainsString('2-bet', $this->knowledge($user)->personal);
        Process::assertRanTimes(fn () => true, 1);

        $file->delete();
        PdfText::prepare();
        $this->assertSame([], Storage::disk('local')->files('advisor-texts'));
    }

    public function test_large_texts_are_narrowed_to_the_question(): void
    {
        foreach (range(1, 40) as $i) {
            $this->first->module->lessons()->create(['title' => "Dars {$i}", 'body' => str_repeat("umumiy gap {$i} ", 300).($i === 23 ? ' kubernetes klasteri' : ''), 'is_preview' => true, 'position' => 10 + $i]);
        }
        $text = $this->knowledge(User::factory()->create(), null, "Kubernetes haqida qayerda o'qiyman?")->personal;

        $this->assertStringContainsString('kubernetes klasteri', $text);
        $this->assertLessThan(60_000, mb_strlen($text));
    }

    public function test_extra_answers_are_given_in_the_site_language(): void
    {
        AdvisorFact::query()->create(['question' => 'Narxi qancha?', 'answer' => 'Bepul.', 'answer_ru' => 'Бесплатно.']);
        app()->setLocale('ru');

        $this->assertStringContainsString("Savol: Narxi qancha?\nJavob: Бесплатно.", $this->knowledge()->common);
    }

    public function test_conversation_continues_only_for_its_owner(): void
    {
        $this->ready();
        $this->api($this->reply(['Birinchi javob']), $this->reply(['Ikkinchi']), $this->reply(['Begona']));
        $user = $this->enrolled();
        $conversation = (string) Str::uuid();

        $this->actingAs($user, 'web');
        $this->events($this->ask('Birinchi savol', $conversation));
        $this->events($this->ask('Davomi', $conversation));
        $this->assertSame(['Birinchi savol', 'Birinchi javob', 'Davomi'], array_column($this->body(1)['messages'], 'content'));
        $this->assertStringNotContainsString($user->email, json_encode($this->body(1)));
        $this->assertStringNotContainsString($user->name, json_encode($this->body(1), JSON_UNESCAPED_UNICODE));

        $this->app['auth']->forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->events($this->ask('Begona savol', $conversation));
        $this->assertCount(1, $this->body(2)['messages']);
    }

    public function test_daily_limits(): void
    {
        $this->ready(['guest_daily_limit' => 1, 'user_daily_limit' => 2]);
        $this->api(...array_map(fn () => $this->reply(['Ha']), range(1, 3)));

        $this->events($this->ask());
        $this->ask()->assertStatus(429)->assertJsonPath('message', __('site.advisor.guest_limit'));

        $this->actingAs(User::factory()->create(), 'web');
        $this->events($this->ask());
        $this->events($this->ask());
        $this->ask()->assertStatus(429)->assertJsonPath('message', __('site.advisor.limit', ['count' => 2]));

        $this->travel(1)->days();
        $this->api($this->reply(['Ertangi']));
        $this->events($this->ask());
    }

    public function test_zero_guest_limit_closes_it_for_guests(): void
    {
        $this->ready(['guest_daily_limit' => 0]);
        $this->ask()->assertStatus(429);
        $this->assertSame(0, AdvisorQuestion::query()->count());
    }

    public function test_monthly_spending_stops_everyone(): void
    {
        $this->ready(['monthly_limit_usd' => 1]);
        $row = ['conversation' => 'x', 'locale' => 'uz', 'question' => 'x', 'outcome' => AdvisorOutcome::Answered, 'model' => 'x', 'cost' => 1_000_000];
        AdvisorQuestion::query()->forceCreate([...$row, 'created_at' => now()->subMonths(2)]);
        $this->api($this->reply(['Ha']));
        $this->events($this->ask());

        AdvisorQuestion::query()->create($row);
        $this->ask()->assertStatus(429)->assertJsonPath('message', __('site.advisor.closed'));
    }

    /** @return iterable<string, array{Response, string}> */
    public static function troubles(): iterable
    {
        $error = fn (int $status, string $type) => new Response($status, ['Content-Type' => 'application/json'], json_encode(['type' => 'error', 'error' => ['type' => $type, 'message' => 'MAXFIY-XATO']]));

        yield 'kalit' => [$error(401, 'authentication_error'), 'authentication_error'];
        yield 'pul' => [$error(400, 'invalid_request_error'), 'invalid_request_error'];
        yield 'band' => [$error(529, 'overloaded_error'), 'overloaded_error'];
    }

    #[DataProvider('troubles')]
    public function test_api_trouble_is_told_plainly_and_not_counted(Response $response, string $error): void
    {
        $this->ready(['guest_daily_limit' => 1]);
        $this->api($response, $this->reply(['Endi javob']));

        $first = $this->ask();
        $this->assertSame([['type' => 'error', 'message' => __('site.advisor.failed')]], $this->events($first));
        $this->assertStringNotContainsString('MAXFIY', $first->streamedContent());
        $this->assertSame($error, AdvisorQuestion::query()->sole()->error);
        $this->assertSame('done', array_last($this->events($this->ask()))['type']);
    }

    public function test_refused_and_cut_answers(): void
    {
        $this->ready();
        $this->api($this->reply([], 'refusal'), $this->reply(['Yarim'], isComplete: false));

        $this->assertSame(__('site.advisor.refused'), $this->events($this->ask())[0]['message']);
        $this->assertSame('error', array_last($this->events($this->ask()))['type']);
        $this->assertSame([AdvisorOutcome::Failed, AdvisorOutcome::Failed], AdvisorQuestion::query()->pluck('outcome')->all());
        $this->assertGreaterThan(0, AdvisorQuestion::query()->min('cost'));
    }

    public function test_unknown_and_off_topic_are_marked(): void
    {
        $this->ready();
        $this->api($this->reply(["Bu haqda saytda ma'lumot yo'q.\n<unk", 'nown/>']), $this->reply(['Faqat sayt haqida. <offtopic/>']));

        $this->assertStringNotContainsString('unk', implode('', array_column($this->events($this->ask()), 'text')));
        $this->events($this->ask());
        $this->assertSame([AdvisorOutcome::Unknown, AdvisorOutcome::OffTopic], AdvisorQuestion::query()->orderBy('id')->pluck('outcome')->all());
    }

    public function test_too_many_answers_at_once(): void
    {
        $this->ready();
        foreach (range(1, 4) as $i) {
            Cache::lock("advisor-slot:{$i}", 60)->get();
        }

        $this->assertSame(__('site.advisor.busy'), $this->events($this->ask())[0]['message']);
    }

    public function test_filter_keeps_ordinary_angle_brackets(): void
    {
        $filter = new AnswerFilter;
        $text = '';
        foreach (str_split("a < b <so'z> <un <sources>K1, D2,K1</sources>") as $letter) {
            $text .= $filter->push($letter);
        }

        $this->assertSame("a < b <so'z> <un ", $text.$filter->rest());
        $this->assertSame(['K1', 'D2'], $filter->sources());
    }

    public function test_answer_html_has_no_links_or_scripts(): void
    {
        $html = Advisor::html("[bos](https://yomon.example) ![r](https://yomon.example/r.png)\n<script>alert(1)</script>\n`docker run`");

        $this->assertStringNotContainsString('yomon', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<code>docker run</code>', $html);
    }

    public function test_window_appears_until_switched_off(): void
    {
        // Kalit yo'q: oyna bor, savol esa saqlanmaydi va yuborilmaydi.
        $this->get('/')->assertInertia(fn ($page) => $page->has('advisor.owner'));
        $this->ask()->assertStatus(429)->assertJsonPath('message', __('site.advisor.soon'));
        $this->assertSame(0, AdvisorQuestion::query()->count());

        $settings = $this->ready(['greeting' => 'Salom!']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('advisor.greeting', 'Salom!')->has('advisor.owner'))->assertDontSee(self::KEY)->assertDontSee('WXYZ');

        $settings->update(['is_enabled' => false]);
        $this->get('/')->assertInertia(fn ($page) => $page->where('advisor', null));
        $this->ask()->assertStatus(429);
    }

    public function test_question_is_validated(): void
    {
        $this->ready();
        $this->ask('')->assertUnprocessable();
        $this->ask(str_repeat('a', 1001))->assertUnprocessable();
        $this->postJson('/maslahatchi', ['question' => 'a', 'conversation' => '1'])->assertUnprocessable();
    }

    private function panel(UserRole $role): static
    {
        $this->app['auth']->forgetGuards();
        moonshine()->flushState();

        return $this->actingAs(User::factory()->create(['role' => $role]), 'moonshine');
    }

    private function save(array $data): TestResponse
    {
        return $this->postJson('/admin/method/advisor-settings-page?method=save', [
            'provider' => 'claude', 'claude_model' => 'claude-haiku-5-5', 'is_enabled' => 1, 'guest_daily_limit' => 3, 'user_daily_limit' => 10, 'monthly_limit_usd' => 7, ...$data,
        ]);
    }

    public function test_admin_saves_the_key_encrypted_and_never_sees_it_again(): void
    {
        $this->api(new Response(200, ['Content-Type' => 'application/json'], '{"id":"claude-haiku-5-5","type":"model","display_name":"x","created_at":"2026-01-01T00:00:00Z"}'));
        $this->panel(UserRole::Admin)->save(['claude_key' => ' '.self::KEY.' '])->assertOk()->assertDontSee(self::KEY);

        $this->assertStringNotContainsString('sinov', DB::table('advisor_settings')->value('connections'));
        $settings = AdvisorSettings::current();
        $this->assertSame(self::KEY, $settings->connection()->key);
        $this->assertSame(AdvisorModel::Haiku->value, $settings->connection()->model);
        $this->assertStringNotContainsString('sinov', $settings->toJson());

        $this->panel(UserRole::Admin)->get(app(AdvisorSettingsPage::class)->getUrl())->assertOk()->assertSee('WXYZ')->assertDontSee('sinov');

        // Tekshirish tugmasi POST yuboradi: GET rad etiladi.
        $this->panel(UserRole::Admin)->get(app(AdvisorSettingsPage::class)->getUrl())->assertSee('data-async-method="post"', false);
        $this->api(new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"x"}}'));
        $this->panel(UserRole::Admin)->postJson('/admin/method/advisor-settings-page?method=check')->assertOk()->assertJsonPath('message', __('panel.advisor.check_key'));

        // Bo'sh qoldirilgan kalit eskisini o'chirmaydi.
        $this->panel(UserRole::Admin)->save([])->assertOk();
        $this->assertSame(self::KEY, AdvisorSettings::current()->connection()->key);
        $this->panel(UserRole::Admin)->save(['claude_remove_key' => 1])->assertOk();
        $this->assertNull(AdvisorSettings::current()->connection()->key);
        $this->assertSame(1, AdvisorSettings::query()->count());
    }

    public function test_wrong_key_is_rejected_or_reported(): void
    {
        $this->panel(UserRole::Admin)->save(['claude_key' => 'kalit'])->assertUnprocessable();
        $this->api(new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"x"}}'));
        $this->panel(UserRole::Admin)->save(['claude_key' => self::KEY])->assertOk()->assertJsonPath('message', __('panel.advisor.saved_but').' '.__('panel.advisor.check_key'));
    }

    public function test_only_admin_opens_the_section(): void
    {
        $this->ready();
        AdvisorQuestion::query()->create(['conversation' => 'x', 'locale' => 'uz', 'question' => 'Sirli savol <img src=x onerror=alert(1)>', 'outcome' => AdvisorOutcome::Unknown, 'model' => 'x']);
        $urls = [app(AdvisorSettingsPage::class)->getUrl(), app(AdvisorFactResource::class)->getIndexPageUrl(), app(AdvisorQuestionResource::class)->getIndexPageUrl()];

        foreach ($urls as $url) {
            $this->panel(UserRole::Admin)->get($url)->assertOk();
        }
        $this->panel(UserRole::Admin)->get($urls[2])->assertSee('Sirli savol')->assertDontSee('<img src=x', false);

        foreach ([UserRole::Teacher, UserRole::Methodist, UserRole::Curator] as $role) {
            foreach ($urls as $url) {
                $this->panel($role)->get($url)->assertForbidden();
            }
            $this->panel($role)->save([])->assertForbidden();
            $this->panel($role)->postJson(app(AdvisorFactResource::class)->getRoute('crud.store'), ['question' => 'a', 'answer' => 'b'])->assertForbidden();
        }
        $this->assertSame(0, AdvisorFact::query()->count());
        $this->panel(UserRole::Admin)->postJson(app(AdvisorFactResource::class)->getRoute('crud.store'), ['question' => 'a', 'answer' => 'b'])->assertSuccessful();
        $this->assertSame(1, AdvisorFact::query()->count());
    }

    /** OpenAI usulidagi javob oqimi. @param  list<string>  $parts */
    private static function stream(array $parts, ?array $usage = ['prompt_tokens' => 1000, 'completion_tokens' => 40, 'total_tokens' => 1100], ?string $finish = 'stop'): string
    {
        $events = array_map(fn (string $text) => ['choices' => [['delta' => ['content' => $text], 'finish_reason' => null]]], $parts);
        $finish && $events[] = ['choices' => [['delta' => [], 'finish_reason' => $finish]]];
        $usage && $events[] = ['choices' => [], 'usage' => $usage];

        return implode('', array_map(fn (array $event) => 'data: '.json_encode($event)."\r\n\r\n", $events)).'data: [DONE]';
    }

    private const GEMINI = 'https://generativelanguage.googleapis.com/v1beta/openai/';

    public function test_gemini_answers(): void
    {
        $this->ready([], AdvisorProvider::Gemini, ['key' => 'AIza-sinov']);
        Http::fake([self::GEMINI.'chat/completions' => Http::response(self::stream(['Doc', "ker.\n<sources>K{$this->course->id}</sour", 'ces>']))]);

        $done = array_last($this->events($this->ask()));
        $this->assertSame('<p>Docker.</p>', trim($done['html']));
        $this->assertCount(1, $done['sources']);

        $row = AdvisorQuestion::query()->sole();
        $this->assertSame('gemini-helium', $row->model);
        $this->assertSame(1000, $row->input_tokens);
        // O'ylashga ketgan 60 token faqat umumiy sonda: u ham hisoblanadi.
        $this->assertSame(100, $row->output_tokens);
        $this->assertSame(2250, $row->cost);
        Http::assertSent(fn (Sent $sent) => $sent->hasHeader('Authorization', 'Bearer AIza-sinov')
            && $sent['reasoning_effort'] === 'low'
            && $sent['messages'][0]['role'] === 'system'
            && str_contains($sent['messages'][0]['content'], 'Docker kursi')
            && array_last($sent['messages']) === ['role' => 'user', 'content' => 'Docker nima?']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('advisor.company', 'Google'));
    }

    public function test_local_model_needs_no_key_and_its_thinking_stays_hidden(): void
    {
        $this->ready([], AdvisorProvider::Custom, ['url' => 'http://localhost:11434/v1', 'model' => 'qwen3:8b']);
        Http::fake(['http://host.docker.internal:11434/v1/chat/completions' => Http::response(self::stream(['<thi', "nk>SIRLI o'y", '</think>', "\n\nJavob <b>"], null))]);

        $events = $this->events($this->ask());
        $this->assertSame('Javob <b>', implode('', array_column($events, 'text')));
        $this->assertStringNotContainsString('SIRLI', json_encode($events));
        $row = AdvisorQuestion::query()->sole();
        $this->assertSame(0, $row->cost);
        $this->assertGreaterThan(0, $row->input_tokens);
        Http::assertSent(fn (Sent $sent) => ! $sent->hasHeader('Authorization'));
        $this->get('/')->assertInertia(fn ($page) => $page->where('advisor.company', null));
    }

    public function test_small_model_gets_only_as_much_text_as_fits(): void
    {
        foreach (range(1, 20) as $i) {
            $this->first->module->lessons()->create(['title' => "Dars {$i}", 'body' => str_repeat("umumiy docker gapi {$i} ", 200), 'is_preview' => true, 'position' => 10 + $i]);
        }
        $this->ready([], AdvisorProvider::Custom, ['url' => 'http://localhost:11434/v1', 'model' => 'kichik', 'context' => 8192]);
        Http::fake(['*' => Http::response(self::stream(['Ha']))]);
        $this->actingAs(User::factory()->create(), 'web');
        $this->events($this->ask());

        Http::assertSent(fn (Sent $sent) => mb_strlen($sent['messages'][0]['content']) < 17_000
            && str_contains($sent['messages'][0]['content'], 'umumiy docker')
            && $sent['max_tokens'] === 2048);
    }

    public function test_unsupported_options_are_dropped_and_asked_again(): void
    {
        $this->ready([], AdvisorProvider::OpenAi, ['key' => 'sk-sinov', 'model' => 'gpt-x']);
        Http::fake(['https://api.openai.com/v1/chat/completions' => Http::sequence()->push(['error' => []], 400)->push(self::stream(['Ha.']))]);

        $this->assertSame('done', array_last($this->events($this->ask()))['type']);
        $sent = Http::recorded()->map(fn (array $pair) => array_keys($pair[0]->data()));
        $this->assertContains('max_completion_tokens', $sent[0]);
        $this->assertSame(['model', 'messages', 'stream'], $sent[1]);
    }

    public function test_other_services_trouble(): void
    {
        $this->ready([], AdvisorProvider::Gemini, ['key' => 'AIza-sinov']);
        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['message' => 'MAXFIY']], 429)
            ->push('data: {"error":{"code":500,"message":"MAXFIY"}}')
            ->push(self::stream(['Yarim'], null, null))
            ->push(self::stream([], null, 'content_filter'))
            ->push('', 302, ['Location' => 'https://yomon.example'])]);

        $messages = array_map(fn () => array_last($this->events($this->ask()))['message'], range(1, 5));
        $this->assertSame([__('site.advisor.busy'), __('site.advisor.failed'), __('site.advisor.failed'), __('site.advisor.refused'), __('site.advisor.failed')], $messages);
        $this->assertSame(['http_429', 'stream_error', 'RuntimeException', 'refusal', 'http_302'], AdvisorQuestion::query()->orderBy('id')->pluck('error')->all());
        Http::assertNotSent(fn (Sent $sent) => str_contains($sent->url(), 'yomon'));
    }

    public function test_admin_connects_gemini_and_other_keys_stay(): void
    {
        $this->ready();
        Http::fake([
            self::GEMINI.'models' => Http::response(['data' => [['id' => 'models/gemini-helium'], ['id' => 'models/gemini-x"><b>']]]),
            self::GEMINI.'chat/completions' => Http::response(['choices' => []]),
        ]);
        $this->panel(UserRole::Admin)->save(['provider' => 'gemini', 'gemini_key' => 'AIza-sinov-1234', 'gemini_model' => 'gemini-helium', 'gemini_price_in' => '0.75', 'gemini_price_out' => 3.75])
            ->assertOk()->assertJsonPath('message', __('panel.advisor.saved'));

        $settings = AdvisorSettings::current();
        $this->assertSame(AdvisorProvider::Gemini, $settings->provider);
        $this->assertSame(0.75, $settings->connection()->priceIn);
        $this->assertSame(self::KEY, $settings->connection(AdvisorProvider::Claude)->key);
        $this->panel(UserRole::Admin)->get(app(AdvisorSettingsPage::class)->getUrl())->assertOk()
            ->assertSee('data-models="[&quot;gemini-helium&quot;', false)->assertDontSee('gemini-x"><b>', false)
            ->assertSee('1234')->assertDontSee('AIza-sinov')->assertDontSee('sinov-kaliti');

        // Yo'q model nomi: mavjudlari aytiladi.
        $this->panel(UserRole::Admin)->save(['provider' => 'gemini', 'gemini_model' => 'gemini-yoq'])->assertOk()->assertSee('gemini-helium');
        $this->assertSame('AIza-sinov-1234', AdvisorSettings::current()->connection()->key);
    }

    public function test_saved_key_is_not_sent_to_a_new_address(): void
    {
        Http::fake(['*/models' => Http::response(['data' => [['id' => 'm']]]), '*' => Http::response(['choices' => []])]);
        $data = ['provider' => 'custom', 'custom_model' => 'm', 'custom_context' => 32000];
        $save = fn (array $more) => $this->panel(UserRole::Admin)->save([...$data, ...$more]);

        $save(['custom_url' => 'https://bir.example/v1/chat/completions', 'custom_key' => 'kalit-1'])->assertOk();
        $this->assertSame('https://bir.example/v1', AdvisorSettings::current()->connection()->url);
        $save(['custom_url' => 'https://bir.example/v2'])->assertOk();
        $this->assertSame('kalit-1', AdvisorSettings::current()->connection()->key);
        $save(['custom_url' => 'https://ikki.example/v1'])->assertOk();
        $this->assertNull(AdvisorSettings::current()->connection()->key);
        Http::assertNotSent(fn (Sent $sent) => str_contains($sent->url(), 'ikki') && $sent->hasHeader('Authorization'));

        $save(['custom_url' => 'http://uch.example/v1'])->assertUnprocessable();
        $save(['custom_url' => 'ftp://uch.example/v1'])->assertUnprocessable();
        $save(['custom_url' => ''])->assertUnprocessable();
        $save(['custom_url' => 'http://192.168.1.5:1234/v1'])->assertOk();
    }

    public function test_local_program_that_is_off_is_reported(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $this->panel(UserRole::Admin)->save(['provider' => 'custom', 'custom_url' => 'http://localhost:11434/v1', 'custom_model' => 'qwen3:8b', 'custom_context' => 8192])
            ->assertOk()->assertJsonPath('message', __('panel.advisor.saved_but').' '.__('panel.advisor.check_local'));
        $this->get(app(AdvisorSettingsPage::class)->getUrl())->assertOk()->assertSee(__('panel.advisor.check_local'));
        $this->get(app(AdvisorSettingsPage::class)->getUrl())->assertDontSee(__('panel.advisor.check_local'));
    }

    public function test_local_addresses(): void
    {
        $at = fn (string $url) => Connection::from(AdvisorProvider::Custom, ['url' => $url, 'model' => 'm']);

        $this->assertSame('http://host.docker.internal:1234/v1/models', $at('http://127.0.0.1:1234/v1')->endpoint('models'));
        $this->assertSame('https://localhost.example/v1/models', $at('https://localhost.example/v1')->endpoint('models'));
        foreach (['http://localhost:1/v1', 'http://192.168.0.2/v1', 'http://[::1]:1/v1', 'http://ollama:1/v1'] as $url) {
            $this->assertTrue($at($url)->isLocal(), $url);
        }
        foreach (['https://openrouter.ai/api/v1', 'https://8.8.8.8/v1'] as $url) {
            $this->assertFalse($at($url)->isLocal(), $url);
        }
        $this->assertSame('openrouter.ai', $at('https://openrouter.ai/api/v1')->company());
    }

    public function test_model_names_come_live_from_the_service(): void
    {
        $names = ['gemini-helium', 'gemini-3.8-flash-lite', 'gemini-3.8-flash-lite-tts', 'gemini-4-live', 'gemini-embedding-2', 'gemini-nano-banana-3', 'gemma-4-31b-it', 'olive-1'];
        Http::fake(['*/models' => Http::response(['data' => array_map(fn (string $name) => ['id' => "models/{$name}"], $names)])]);
        $ask = fn (array $data, UserRole $role = UserRole::Admin) => $this->panel($role)->postJson('/admin/method/advisor-settings-page?method=models', $data);

        $ask(['provider' => 'gemini'])->assertOk()->assertExactJson(['message' => __('panel.advisor.models_need_key')]);
        $ask(['provider' => 'custom'])->assertOk()->assertExactJson(['message' => __('panel.advisor.models_need_url')]);
        Http::assertNothingSent();

        // Kalit hali saqlanmagan bo'lsa ham ro'yxat chiqadi va hech narsa saqlanmaydi.
        $ask(['provider' => 'gemini', 'gemini_key' => ' AIza-yangi '])->assertOk()
            ->assertExactJson(['models' => ['gemini-helium', 'gemini-3.8-flash-lite', 'gemma-4-31b-it', 'olive-1']]);
        Http::assertSent(fn (Sent $sent) => $sent->hasHeader('Authorization', 'Bearer AIza-yangi'));
        $this->assertSame(0, AdvisorSettings::query()->count());

        $this->ready([], AdvisorProvider::Custom, ['url' => 'https://bir.example/v1', 'key' => 'kalit-1', 'model' => 'm']);
        $ask(['provider' => 'custom', 'custom_url' => 'https://bir.example/v1'])->assertOk()->assertJsonCount(4, 'models');
        $ask(['provider' => 'custom', 'custom_url' => 'https://ikki.example/v1'])->assertOk();
        Http::assertSent(fn (Sent $sent) => str_contains($sent->url(), 'bir') && $sent->hasHeader('Authorization', 'Bearer kalit-1'));
        Http::assertNotSent(fn (Sent $sent) => str_contains($sent->url(), 'ikki') && $sent->hasHeader('Authorization'));

        $ask(['provider' => 'custom', 'custom_url' => 'http://uch.example/v1'])->assertUnprocessable();
        $ask(['provider' => 'claude'])->assertUnprocessable();
        $ask(['provider' => 'gemini', 'gemini_key' => 'k'], UserRole::Teacher)->assertForbidden();
    }

    public function test_wrong_key_and_voice_model_are_explained(): void
    {
        Http::fake(['*/models' => Http::sequence()->push([], 400)->push(['data' => [['id' => 'models/gemini-3.8-flash-lite-tts']]])]);
        $this->panel(UserRole::Admin)->postJson('/admin/method/advisor-settings-page?method=models', ['provider' => 'gemini', 'gemini_key' => 'k'])
            ->assertOk()->assertExactJson(['message' => __('panel.advisor.check_key')]);
        $this->panel(UserRole::Admin)->save(['provider' => 'gemini', 'gemini_key' => 'k', 'gemini_model' => 'gemini-3.8-flash-lite-tts'])
            ->assertOk()->assertJsonPath('message', __('panel.advisor.saved_but').' '.__('panel.advisor.check_not_chat', ['model' => 'gemini-3.8-flash-lite-tts']));
    }
}
