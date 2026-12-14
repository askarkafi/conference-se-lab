<?php

namespace Database\Seeders;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\Organization;
use App\Modules\Identity\Infrastructure\OrganizationMembership;
use App\Modules\Identity\Infrastructure\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) ||
            ! in_array(DB::connection()->getDatabaseName(), ['conferencese_dev', 'conferencese_test'], true)) {
            throw new LogicException('Synthetic data are limited to the designated development and test databases.');
        }

        DB::transaction(function (): void {
            $first = Organization::firstOrCreate(['name' => 'انجمن مهندسی نرم‌افزار آفتاب']);
            $second = Organization::firstOrCreate(['name' => 'Mehr Research Institute']);
            $organizer = $this->user('organizer.a@example.test', 'نیلوفر نادری');
            $other = $this->user('organizer.b@example.test', 'Arman Moradi');
            $reader = $this->user('member@example.test', 'سارا کریمی');
            $this->membership($organizer, $first, 'organizer');
            $this->membership($other, $second, 'organizer');
            $this->membership($reader, $first, 'member');
            $this->conference($first, $organizer, 'همایش ملی مهندسی نرم‌افزار', '20d650e6-510f-4aca-93f1-30b1ceda0374');
            $this->conference($second, $other, 'Research Systems Forum', 'f53d66de-d5a8-4571-83c9-90fcaf68f254');
        });
    }

    private function user(string $email, string $name): User
    {
        return User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'LocalDemo!051', 'active' => true]);
    }

    private function membership(User $user, Organization $organization, string $role): void
    {
        OrganizationMembership::firstOrCreate(
            ['user_id' => $user->id, 'organization_id' => $organization->id], ['role' => $role],
        );
    }

    private function conference(Organization $organization, User $creator, string $title, string $key): void
    {
        $timezone = 'Asia/Tehran';
        Conference::firstOrCreate(
            ['organization_id' => $organization->id, 'created_by' => $creator->id, 'creation_key' => $key],
            ['title' => $title, 'timezone' => $timezone, 'status' => 'draft',
                'creation_fingerprint' => hash('sha256', json_encode([$title, $timezone], JSON_THROW_ON_ERROR))],
        );
    }
}
