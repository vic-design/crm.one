<?php

namespace Database\Seeders;

use App\Enums\ClientType;
use App\Enums\ClientUserRole;
use App\Enums\ContactType;
use App\Models\Client;
use App\Models\ClientDetailType;
use App\Models\ClientProfile;
use App\Models\ClientProfileDetail;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    private Generator $faker;

    public function __construct()
    {
        $this->faker = FakerFactory::create('ru_RU');
    }

    public function run(): void
    {
        DB::transaction(function () {
            // 1. Создаём 10 менеджеров
            $managers = $this->createManagers(10);

            // 2. Создаём теги
            $tags = $this->createTags();

            // 3. Кэшируем типы характеристик
            /** @var Collection<string, ClientDetailType> $detailTypes */
            $detailTypes = ClientDetailType::all()->keyBy('name');

            // 4. Создаём юридические лица (7 шт)
            $companies = [];
            for ($i = 0; $i < 7; $i++) {
                $companies[] = $this->createLegalEntity($managers, $tags, $detailTypes);
            }

            // 5. Создаём физических лиц (15 шт)
            $individuals = [];
            for ($i = 0; $i < 15; $i++) {
                $individuals[] = $this->createIndividual($managers, $tags, $detailTypes);
            }

            // 6. Создаём сотрудников (привязываем к компаниям)
            foreach ($companies as $company) {
                $employeeCount = rand(2, 5); // 2-5 сотрудников на компанию
                for ($i = 0; $i < $employeeCount; $i++) {
                    $this->createEmployee($company, $managers, $tags, $detailTypes);
                }
            }
        });
    }

    /**
     * Создание менеджеров
     *
     * @param int $count
     * @return array<int, User>
     */
    private function createManagers(int $count): array
    {
        $managers = [];
        $managerRole = Role::where('name', 'manager')->first();

        for ($i = 0; $i < $count; $i++) {
            $user = User::create([
                'name' => $this->faker->unique()->name(),
                'email' => $this->faker->unique()->safeEmail(),
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);

            if ($managerRole) {
                $user->assignRole($managerRole);
            }

            $managers[] = $user;
        }

        return $managers;
    }

    /**
     * Создание тегов
     *
     * @return array<int, Tag>
     */
    private function createTags(): array
    {
        $tagNames = ['VIP', 'Новый', 'Партнёр', 'Должник', 'Неактивный', 'Приоритет', 'Тестовый'];
        $colors = ['#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#6b7280', '#8b5cf6', '#ec4899'];

        $tags = [];
        foreach ($tagNames as $index => $name) {
            $tags[] = Tag::firstOrCreate(
                ['name' => $name],
                ['color' => $colors[$index]]
            );
        }

        return $tags;
    }

    /**
     * Создание юридического лица
     *
     * @param array<int, User> $managers
     * @param array<int, Tag> $tags
     * @param Collection<string, ClientDetailType> $detailTypes
     * @return Client
     */
    private function createLegalEntity(array $managers, array $tags, Collection $detailTypes): Client
    {
        $companyName = $this->faker->unique()->company();

        $client = Client::create([
            'name' => $companyName,
            'type' => ClientType::LEGAL,
            'parent_id' => null,
            'is_active' => $this->faker->boolean(80),
        ]);

        $profile = $client->profile()->create([
            'bio' => $this->faker->optional(0.8)->paragraph(),
        ]);

        $this->addLegalEntityDetails($profile, $detailTypes);
        $this->addContactsToProfile($profile, rand(2, 4));
        $this->attachManagers($client, $managers);
        $this->attachTags($client, $tags, rand(0, 2));

        return $client;
    }

    /**
     * Создание физического лица
     *
     * @param array<int, User> $managers
     * @param array<int, Tag> $tags
     * @param Collection<string, ClientDetailType> $detailTypes
     * @return Client
     */
    private function createIndividual(array $managers, array $tags, Collection $detailTypes): Client
    {
        $fullName = $this->faker->unique()->name();

        $client = Client::create([
            'name' => $fullName,
            'type' => ClientType::INDIVIDUAL,
            'parent_id' => null,
            'is_active' => $this->faker->boolean(90),
        ]);

        $profile = $client->profile()->create([
            'bio' => $this->faker->optional(0.6)->sentence(),
        ]);

        $this->addIndividualDetails($profile, $detailTypes);
        $this->addContactsToProfile($profile, rand(1, 3));
        $this->attachManagers($client, $managers);
        $this->attachTags($client, $tags, rand(0, 2));

        return $client;
    }

    /**
     * Создание сотрудника (привязан к компании)
     *
     * @param Client $company
     * @param array<int, User> $managers
     * @param array<int, Tag> $tags
     * @param Collection<string, ClientDetailType> $detailTypes
     * @return Client
     */
    private function createEmployee(Client $company, array $managers, array $tags, Collection $detailTypes): Client
    {
        $fullName = $this->faker->unique()->name();

        $client = Client::create([
            'name' => $fullName,
            'type' => ClientType::EMPLOYEE,
            'parent_id' => $company->id,
            'is_active' => $this->faker->boolean(95),
        ]);

        $profile = $client->profile()->create([
            'bio' => $this->faker->optional(0.5)->sentence(),
        ]);

        $this->addEmployeeDetails($profile, $detailTypes);
        $this->addContactsToProfile($profile, rand(1, 3));
        $this->attachManagers($client, $managers);
        $this->attachTags($client, $tags, rand(0, 1));

        return $client;
    }

    /**
     * Добавление контактов к профилю
     *
     * @param ClientProfile $profile
     * @param int $count
     * @return void
     */
    private function addContactsToProfile(ClientProfile $profile, int $count): void
    {
        $contactTypes = [
            ContactType::PHONE,
            ContactType::TELEGRAM,
            ContactType::WHATSAPP,
            ContactType::SKYPE,
        ];

        for ($i = 0; $i < $count; $i++) {
            $type = $this->faker->randomElement($contactTypes);

            $value = match ($type) {
                ContactType::PHONE => $this->faker->phoneNumber(),
                ContactType::TELEGRAM => '@' . $this->faker->userName(),
                ContactType::WHATSAPP => $this->faker->phoneNumber(),
                ContactType::SKYPE => $this->faker->userName(),
                default => $this->faker->word(),
            };

            $profile->contacts()->create([
                'type' => $type,
                'value' => $value,
                'description' => $this->faker->optional(0.3)->word(),
            ]);
        }
    }

    /**
     * Добавление характеристик для юрлица
     *
     * @param ClientProfile $profile
     * @param Collection<string, ClientDetailType> $detailTypes
     * @return void
     */
    private function addLegalEntityDetails(ClientProfile $profile, Collection $detailTypes): void
    {
        $legalDetails = [
            'ИНН' => fn(): string => $this->faker->numerify('##########'),
            'КПП' => fn(): string => $this->faker->numerify('#########'),
            'ОГРН' => fn(): string => $this->faker->numerify('#############'),
            'Юридический адрес' => fn(): string => $this->faker->address(),
            'ФИО Генерального директора' => fn(): string => $this->faker->name(),
            'Банк и БИК' => fn(): string => 'р/с ' . $this->faker->numerify('40702810############') . ', БИК ' . $this->faker->numerify('04########'),
        ];

        foreach ($legalDetails as $typeName => $generator) {
            $typeModel = $detailTypes->get($typeName);

            ClientProfileDetail::create([
                'client_profile_id' => $profile->id,
                'client_detail_type_id' => $typeModel?->id,
                'custom_type_name' => $typeModel ? null : $typeName,
                'value' => $generator(),
                'details' => null,
            ]);
        }
    }

    /**
     * Добавление характеристик для физлица
     *
     * @param ClientProfile $profile
     * @param Collection<string, ClientDetailType> $detailTypes
     * @return void
     */
    private function addIndividualDetails(ClientProfile $profile, Collection $detailTypes): void
    {
        $individualDetails = [
            'Серия и номер паспорта' => fn(): string => $this->faker->numerify('#### ######'),
            'Дата выдачи паспорта' => fn(): string => $this->faker->date('d.m.Y', '-5 years'),
            'Кем выдан паспорт' => fn(): string => 'ОВД ' . $this->faker->city(),
            'СНИЛС' => fn(): string => $this->faker->numerify('###-###-### ##'),
            'Дата рождения' => fn(): string => $this->faker->date('d.m.Y', '-18 years'),
        ];

        foreach ($individualDetails as $typeName => $generator) {
            $typeModel = $detailTypes->get($typeName);

            ClientProfileDetail::create([
                'client_profile_id' => $profile->id,
                'client_detail_type_id' => $typeModel?->id,
                'custom_type_name' => $typeModel ? null : $typeName,
                'value' => $generator(),
                'details' => null,
            ]);
        }
    }

    /**
     * Добавление характеристик для сотрудника
     *
     * @param ClientProfile $profile
     * @param Collection<string, ClientDetailType> $detailTypes
     * @return void
     */
    private function addEmployeeDetails(ClientProfile $profile, Collection $detailTypes): void
    {
        $employeeDetails = [
            'Должность' => fn(): string => $this->faker->jobTitle(),
            'Табельный номер' => fn(): string => 'EMP-' . $this->faker->unique()->numerify('###'),
            'Дата приёма' => fn(): string => $this->faker->date('d.m.Y', '-3 years'),
            'Отдел' => fn(): string => $this->faker->randomElement(['Руководство', 'Бухгалтерия', 'Продажи', 'Маркетинг', 'IT', 'HR']),
        ];

        foreach ($employeeDetails as $typeName => $generator) {
            $typeModel = $detailTypes->get($typeName);

            ClientProfileDetail::create([
                'client_profile_id' => $profile->id,
                'client_detail_type_id' => $typeModel?->id,
                'custom_type_name' => $typeModel ? null : $typeName,
                'value' => $generator(),
                'details' => null,
            ]);
        }
    }

    /**
     * Привязка менеджеров к клиенту
     *
     * @param Client $client
     * @param array<int, User> $managers
     * @return void
     */
    private function attachManagers(Client $client, array $managers): void
    {
        $pool = collect($managers);

        $creator = $pool->random();
        $client->managers()->attach($creator->id, ['role' => ClientUserRole::CREATOR->value]);

        // Владелец: чаще сам создатель, иначе другой менеджер
        $owner = $this->faker->boolean(60)
            ? $creator
            : $pool->where('id', '!=', $creator->id)->random();

        if ($owner->id !== $creator->id) {
            $client->managers()->attach($owner->id, ['role' => ClientUserRole::OWNER->value]);
        }

        // Наблюдатели: 0..3 из оставшихся
        $remaining = $pool->whereNotIn('id', [$creator->id, $owner->id])->values();
        $count = min(rand(0, 3), $remaining->count());

        foreach ($remaining->shuffle()->take($count) as $obs) {
            $client->managers()->attach($obs->id, ['role' => ClientUserRole::OBSERVER->value]);
        }
    }

    /**
     * Привязка тегов к клиенту
     *
     * @param Client $client
     * @param array<int, Tag> $tags
     * @param int $count
     * @return void
     */
    private function attachTags(Client $client, array $tags, int $count): void
    {
        if ($count > 0 && count($tags) > 0) {
            $selectedTags = $this->faker->randomElements($tags, min($count, count($tags)));
            foreach ($selectedTags as $tag) {
                $client->tags()->attach($tag->id);
            }
        }
    }
}
