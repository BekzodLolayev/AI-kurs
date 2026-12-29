<?php

namespace App\MoonShine\Pages;

use App\Advisor\Connection;
use App\Advisor\OpenAiWriter;
use App\Advisor\Writers;
use App\Enums\AdvisorModel;
use App\Enums\AdvisorOutcome;
use App\Enums\AdvisorProvider;
use App\Models\AdvisorQuestion;
use App\Models\AdvisorSettings;
use App\MoonShine\Panel;
use App\MoonShine\Resources\AdvisorQuestionResource;
use App\MoonShine\Translations;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use MoonShine\AssetManager\Css;
use MoonShine\AssetManager\Js;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Alert;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Layout\LineBreak;
use MoonShine\UI\Components\Metrics\Wrapped\ValueMetric;
use MoonShine\UI\Fields\Field;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Password;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

#[SkipMenu]
class AdvisorSettingsPage extends Page
{
    private const LIMITS = ['guest_daily_limit' => 100, 'user_daily_limit' => 1000, 'monthly_limit_usd' => 10000];

    /** Qoidalar va kurslar ro'yxati shundan kichik modelga sig'maydi. */
    private const MIN_CONTEXT = 8192;

    public function getTitle(): string
    {
        return __('panel.menu.advisor_settings');
    }

    public function getBreadcrumbs(): array
    {
        return ['#' => $this->getTitle()];
    }

    protected function prepareBeforeRender(): void
    {
        abort_unless(Panel::can('viewAny', AdvisorSettings::class), 403);

        parent::prepareBeforeRender();
    }

    protected function components(): iterable
    {
        $settings = AdvisorSettings::current();
        $spent = AdvisorQuestion::spentThisMonth() / 1_000_000;
        $month = fn () => AdvisorQuestion::query()->where('created_at', '>=', now()->startOfMonth());
        [$icon, $type, $state] = match (true) {
            ! $settings->connection()->isComplete() => ['key', 'warning', 'no_key'],
            ! $settings->is_enabled => ['pause-circle', 'default', 'off'],
            $spent >= $settings->monthly_limit_usd => ['exclamation-triangle', 'error', 'over_limit'],
            default => ['check-circle', 'success', 'on'],
        };

        $result = session('advisor_saved');

        return [
            ...($result ? [Alert::make(...$result['look'])->content(e($result['text'])), LineBreak::make()] : []),
            // Hozirgina xato chiqqan bo'lsa, yonida "ishlayapti" deb turmasin.
            ...($state === 'on' && ($result['look'][1] ?? null) === 'error' ? [] : [Alert::make($icon, $type)->content(__("panel.advisor.state.{$state}")), LineBreak::make()]),
            // Xizmat ulanmagan ekan, hisob ham yo'q: birinchi bo'lib ulanish maydonlari ko'rinadi.
            ...(! $settings->connection()->isComplete() ? [] : [
                Grid::make([
                    $this->metric('spent', '$'.number_format($spent, 2).' / $'.$settings->monthly_limit_usd, 'banknotes'),
                    $this->metric('questions', $month()->count(), 'chat-bubble-left-right'),
                    $this->metric('unknown', $month()->where('outcome', AdvisorOutcome::Unknown)->count(), 'question-mark-circle'),
                ]),
                LineBreak::make(),
            ]),
            FormBuilder::make()
                ->name('advisor-settings')
                ->asyncMethod('save', page: $this)
                ->fill($this->values($settings))
                ->fields([
                    Box::make(__('panel.advisor.connection'), [
                        Select::make(__('panel.advisor.service'), 'provider')
                            ->options(collect(AdvisorProvider::cases())->mapWithKeys(fn (AdvisorProvider $provider) => [$provider->value => $provider->toString()])->all())
                            ->hint(__('panel.advisor.service_hint'))
                            ->required(),
                        ...array_merge(...array_map(fn (AdvisorProvider $provider) => $this->fieldsFor($provider, $settings), AdvisorProvider::cases())),
                    ]),
                    Box::make(__('panel.advisor.window'), [
                        Switcher::make(__('panel.advisor.enabled'), 'is_enabled'),
                        Translations::tabs(fn (string $suffix, bool $isMain) => [
                            Textarea::make(Translations::label(__('panel.advisor.greeting'), $suffix), "greeting{$suffix}")
                                ->customAttributes(['rows' => 3, 'maxlength' => 500])
                                ->hint(__('panel.advisor.greeting_hint')),
                        ]),
                    ]),
                    Box::make(__('panel.advisor.limits'), [
                        Flex::make([
                            Number::make(__('panel.advisor.guest_limit'), 'guest_daily_limit')->min(0)->max(self::LIMITS['guest_daily_limit'])->required()->hint(__('panel.advisor.guest_limit_hint')),
                            Number::make(__('panel.advisor.user_limit'), 'user_daily_limit')->min(1)->max(self::LIMITS['user_daily_limit'])->required(),
                            Number::make(__('panel.advisor.month_limit'), 'monthly_limit_usd')->min(1)->max(self::LIMITS['monthly_limit_usd'])->required()->hint(__('panel.advisor.month_limit_hint')),
                        ]),
                    ]),
                ])
                ->submit(__('panel.advisor.save'), ['class' => 'btn-primary']),
            LineBreak::make(),
            Flex::make([
                ...($settings->connection()->isComplete() ? [
                    ActionButton::make(__('panel.advisor.check'))->icon('signal')->method('check', page: $this)
                        // Oddiy tugmada method() yozgan GET ustidan yozilmasa, async(POST) kuchga kirmaydi.
                        ->customAttributes(['data-async-method' => HttpMethod::POST->value], override: true),
                ] : []),
                ActionButton::make(__('panel.advisor.see_unknown'), app(AdvisorQuestionResource::class)->getIndexPageUrl(['query-tag' => AdvisorOutcome::Unknown->value]))->icon('question-mark-circle'),
            ])->justifyAlign('start'),
        ];
    }

    /** Har xizmatning o'z maydonlari bor, tanlanganiniki ko'rinadi. @return list<ComponentContract> */
    private function fieldsFor(AdvisorProvider $provider, AdvisorSettings $settings): array
    {
        $name = $provider->value;
        $saved = $settings->details($provider);
        $key = $saved['key'] ?? null;
        $isCustom = $provider === AdvisorProvider::Custom;
        $fields = [];

        if ($isCustom) {
            $fields[] = Text::make(__('panel.advisor.url'), "{$name}_url")
                ->customAttributes(['maxlength' => 300, 'placeholder' => 'http://localhost:11434/v1'])
                ->hint(__('panel.advisor.url_hint'));
        }

        $fields[] = Password::make(__($isCustom ? 'panel.advisor.key_optional' : 'panel.advisor.key'), "{$name}_key")
            ->customAttributes(['autocomplete' => 'off', 'maxlength' => 500])
            ->placeholder($key ? '•••• '.substr($key, -4) : '')
            ->hint(__($key ? 'panel.advisor.key_saved' : "panel.advisor.key_hint.{$name}", ['last' => substr((string) $key, -4)]));

        if ($key) {
            $fields[] = Switcher::make(__('panel.advisor.key_remove'), "{$name}_remove_key");
        }

        if ($provider === AdvisorProvider::Claude) {
            $fields[] = Select::make(__('panel.advisor.model_label'), "{$name}_model")
                ->options(collect(AdvisorModel::cases())->mapWithKeys(fn (AdvisorModel $model) => [$model->value => $model->toString()])->all())
                ->hint(__('panel.advisor.model_hint'));
        } else {
            $fields[] = Text::make(__('panel.advisor.model_name'), "{$name}_model")
                ->customAttributes([
                    'maxlength' => 150,
                    'autocomplete' => 'off',
                    'data-models-url' => '/admin/method/advisor-settings-page?method=models',
                    'data-provider' => $name,
                    'data-models' => json_encode(OpenAiWriter::forSuggestions($saved['models'] ?? [])),
                    'data-loading' => __('panel.advisor.models_loading'),
                    'data-empty' => __('panel.advisor.models_empty'),
                    'data-failed' => __('panel.advisor.check_network'),
                ])
                ->hint(__("panel.advisor.model_name_hint.{$name}"));
            $fields[] = Number::make(__('panel.advisor.price_in'), "{$name}_price_in")->min(0)->max(1000)->step(0.001)->hint(__('panel.advisor.price_hint'));
            $fields[] = Number::make(__('panel.advisor.price_out'), "{$name}_price_out")->min(0)->max(1000)->step(0.001);
        }

        if ($isCustom) {
            $fields[] = Number::make(__('panel.advisor.context'), "{$name}_context")->min(self::MIN_CONTEXT)->max(2_000_000)->hint(__('panel.advisor.context_hint'));
        }

        return [
            ...array_map(fn (Field $field) => $field->showWhen('provider', $name), $fields),
        ];
    }

    #[AsyncMethod]
    public function save(Request $request, Writers $writers): JsonResponse
    {
        Panel::authorize('update', AdvisorSettings::class);
        $provider = AdvisorProvider::tryFrom((string) $request->input('provider'));
        $name = $provider?->value ?? 'claude';
        $isCustom = $provider === AdvisorProvider::Custom;
        $this->tidy($request, $name);

        $data = $request->validate([
            'provider' => ['required', Rule::enum(AdvisorProvider::class)],
            "{$name}_key" => ['nullable', 'string', 'max:500', $provider === AdvisorProvider::Claude ? 'regex:/^sk-ant-[\x21-\x7E]{10,}$/' : 'regex:/^[\x21-\x7E]+$/'],
            "{$name}_remove_key" => ['nullable', 'boolean'],
            "{$name}_model" => ['required', 'string', 'max:150', ...($provider === AdvisorProvider::Claude ? [Rule::enum(AdvisorModel::class)] : [])],
            "{$name}_url" => [Rule::requiredIf($isCustom), 'nullable', 'string', 'max:300', 'url:http,https', $this->safeUrl(...)],
            "{$name}_price_in" => ['nullable', 'numeric', 'between:0,1000'],
            "{$name}_price_out" => ['nullable', 'numeric', 'between:0,1000'],
            "{$name}_context" => [Rule::requiredIf($isCustom), 'nullable', 'integer', 'between:'.self::MIN_CONTEXT.',2000000'],
            'is_enabled' => ['nullable', 'boolean'],
            ...Translations::rules(['greeting' => ['nullable', 'string', 'max:500']]),
            'guest_daily_limit' => ['required', 'integer', 'between:0,'.self::LIMITS['guest_daily_limit']],
            'user_daily_limit' => ['required', 'integer', 'between:1,'.self::LIMITS['user_daily_limit']],
            'monthly_limit_usd' => ['required', 'integer', 'between:1,'.self::LIMITS['monthly_limit_usd']],
        ], ["{$name}_key.regex" => __($provider === AdvisorProvider::Claude ? 'panel.advisor.key_wrong' : 'panel.advisor.key_spaces')], [
            "{$name}_key" => __('panel.advisor.key'),
            "{$name}_model" => __('panel.advisor.model_label'),
            "{$name}_url" => __('panel.advisor.url'),
            "{$name}_price_in" => __('panel.advisor.price_in'),
            "{$name}_price_out" => __('panel.advisor.price_out'),
            "{$name}_context" => __('panel.advisor.context'),
            'guest_daily_limit' => __('panel.advisor.guest_limit'),
            'user_daily_limit' => __('panel.advisor.user_limit'),
            'monthly_limit_usd' => __('panel.advisor.month_limit'),
        ]);

        $settings = AdvisorSettings::current();
        $settings->fill([...$data, 'is_enabled' => $request->boolean('is_enabled')]);
        $settings->connect($provider, $this->connectionData($settings, $provider, $data, $request->boolean("{$name}_remove_key")));

        // Xato kalit bilan sayt jim turib qolmasin: ulanish saqlash paytida tekshiriladi.
        $problem = $settings->connection()->isComplete() ? $this->problem($settings, $writers) : __('panel.advisor.state.no_key');
        $settings->save();

        $text = $problem ? __('panel.advisor.saved_but').' '.$problem : __('panel.advisor.saved');
        // Sahifa darrov yangilanadi va oddiy xabarni o'qib bo'lmaydi: natija sahifaning o'zida turadi.
        session()->flash('advisor_saved', ['look' => $problem ? ['exclamation-triangle', 'error'] : ['check-circle', 'success'], 'text' => $text]);

        return JsonResponse::make()->toast($text, $problem ? ToastType::WARNING : ToastType::SUCCESS)->redirect($this->getUrl());
    }

    #[AsyncMethod]
    public function check(Writers $writers): JsonResponse
    {
        Panel::authorize('update', AdvisorSettings::class);
        $settings = AdvisorSettings::current();
        $problem = $settings->connection()->isComplete() ? $this->problem($settings, $writers) : __('panel.advisor.state.no_key');
        $settings->exists && $settings->save();

        return JsonResponse::make()->toast($problem ?? __('panel.advisor.check_ok'), $problem ? ToastType::ERROR : ToastType::SUCCESS);
    }

    /** Model nomi maydoni uchun: hali saqlanmagan kalit bilan ham ro'yxatni xizmatning o'zidan oladi. */
    #[AsyncMethod]
    public function models(Request $request): JsonResponse
    {
        Panel::authorize('update', AdvisorSettings::class);
        $request->validate(['provider' => ['required', Rule::in([AdvisorProvider::Gemini->value, AdvisorProvider::OpenAi->value, AdvisorProvider::Custom->value])]]);
        $provider = AdvisorProvider::from($request->input('provider'));
        $name = $provider->value;
        $this->tidy($request, $name);
        $data = $request->validate([
            "{$name}_key" => ['nullable', 'string', 'max:500', 'regex:/^[\x21-\x7E]+$/'],
            "{$name}_url" => ['nullable', 'string', 'max:300', 'url:http,https', $this->safeUrl(...)],
        ], ["{$name}_key.regex" => __('panel.advisor.key_spaces')], ["{$name}_url" => __('panel.advisor.url')]);

        $connection = Connection::from($provider, $this->connectionData(AdvisorSettings::current(), $provider, $data, false));

        if ($provider === AdvisorProvider::Custom ? $connection->url === null : $connection->key === null) {
            return JsonResponse::make(['message' => __($provider === AdvisorProvider::Custom ? 'panel.advisor.models_need_url' : 'panel.advisor.models_need_key')]);
        }

        $writer = new OpenAiWriter($connection);
        $problem = $writer->loadModels();

        return JsonResponse::make(['message' => $problem, 'models' => OpenAiWriter::forSuggestions($writer->models())]);
    }

    private function tidy(Request $request, string $name): void
    {
        $request->merge([
            "{$name}_key" => trim((string) $request->input("{$name}_key")) ?: null,
            // Hujjatlardan to'liq manzil nusxalanadi, bizga esa uning boshi kerak.
            "{$name}_url" => preg_replace('#/+(chat/completions/*)?$#', '', trim((string) $request->input("{$name}_url"))) ?: null,
        ]);
    }

    protected function assets(): array
    {
        $version = fn (string $file) => $file.'?v='.filemtime(public_path($file));

        return [
            Css::make($version('panel/model-names.css')),
            Js::make($version('panel/model-names.js'))->defer(),
        ];
    }

    /** @param  array<string, mixed>  $data @return array<string, mixed> */
    private function connectionData(AdvisorSettings $settings, AdvisorProvider $provider, #[\SensitiveParameter] array $data, bool $removesKey): array
    {
        $saved = $settings->details($provider);
        $get = fn (string $field) => $data["{$provider->value}_{$field}"] ?? null;
        // Manzil boshqa serverga almashsa, eski kalit unga yuborilmaydi.
        $isSameHost = parse_url((string) $get('url'), PHP_URL_HOST) === parse_url((string) ($saved['url'] ?? ''), PHP_URL_HOST);
        $number = fn (string $field) => $get($field) === null ? null : (float) $get($field);

        return [
            'key' => $get('key') ?? ($removesKey || ! $isSameHost ? null : $saved['key'] ?? null),
            'model' => trim((string) $get('model')),
            ...($provider === AdvisorProvider::Claude ? [] : ['price_in' => $number('price_in') ?? 0, 'price_out' => $number('price_out') ?? 0]),
            ...($provider === AdvisorProvider::Custom ? ['url' => $get('url'), 'context' => (int) $get('context')] : []),
            'models' => $isSameHost ? $saved['models'] ?? [] : [],
        ];
    }

    /** Kalit ochiq kanaldan ketmasin: https shart, faqat ichki tarmoqda http mumkin. */
    private function safeUrl(string $attribute, mixed $value, Closure $fail): void
    {
        $host = trim((string) parse_url((string) $value, PHP_URL_HOST), '[]');

        if (str_starts_with(strtolower((string) $value), 'http:') && ! Connection::isLocalHost($host)) {
            $fail(__('panel.advisor.url_https'));
        }
    }

    /** Tekshiradi va topilgan modellar nomini maydondagi tavsiyalar uchun eslab qoladi. */
    private function problem(AdvisorSettings $settings, Writers $writers): ?string
    {
        $writer = $writers->for($settings->connection());
        $problem = $writer->problem();

        if ($writer->models() !== []) {
            $settings->connect($settings->provider, [...$settings->details($settings->provider), 'models' => OpenAiWriter::forSuggestions($writer->models())]);
        }

        return $problem;
    }

    /** Kalitlar bu yerga hech qachon qo'shilmaydi. @return array<string, mixed> */
    private function values(AdvisorSettings $settings): array
    {
        $values = [
            ...$settings->only(['is_enabled', 'greeting', 'greeting_ru', 'greeting_en', 'guest_daily_limit', 'user_daily_limit', 'monthly_limit_usd']),
            'provider' => $settings->provider->value,
        ];

        foreach (AdvisorProvider::cases() as $provider) {
            $saved = [...$provider->defaults(), ...$settings->details($provider)];
            foreach (['url', 'model', 'price_in', 'price_out', 'context'] as $field) {
                $values["{$provider->value}_{$field}"] = $saved[$field] ?? null;
            }
        }

        return $values;
    }

    private function metric(string $name, int|string $value, string $icon): Column
    {
        return Column::make([
            ValueMetric::make(__("panel.advisor.metric.{$name}"))->value($value)->icon($icon),
        ], colSpan: 4, adaptiveColSpan: 12);
    }
}
