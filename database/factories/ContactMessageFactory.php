<?php

namespace Database\Factories;

use App\Enums\ContactMessageStatus;
use App\Enums\ContactMessageType;
use App\Models\ContactMessage;
use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    protected $model = ContactMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'division_id' => Division::factory(),
            'type' => ContactMessageType::Contact,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'company' => fake()->optional()->company(),
            'job_id' => null,
            'subject' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'status' => ContactMessageStatus::New,
            'ip' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function forDivision(Division $division): static
    {
        return $this->state(fn (array $attributes): array => [
            'division_id' => $division->id,
        ]);
    }

    public function ftpRequest(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ContactMessageType::FtpRequest,
            'subject' => 'FTP account request',
            'company' => fake()->company(),
            'job_id' => 'CE-'.now()->format('Y').'-00001',
        ]);
    }
}
